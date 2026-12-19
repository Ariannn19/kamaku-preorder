<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Models\Category;
use App\Models\Event;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::with([
            'event',
            'categories',
            'variants' => fn ($query) => $query->active()->with([
                'details' => fn ($d) => $d->active()->withCount('orderItems'),
            ]),
        ])
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where('nama_produk', 'like', '%'.trim((string) $request->q).'%');
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status_katalog', $request->status);
            })
            ->when($request->tipe === 'general', fn ($query) => $query->general())
            ->when($request->tipe === 'event', fn ($query) => $query->forEvent())
            ->when($request->filled('po_status'), function ($query) use ($request) {
                $this->applyPoStatusFilter($query, (string) $request->po_status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    public function create(): View
    {
        $events = Event::orderBy('tanggal_mulai', 'desc')->get();
        $categories = Category::orderBy('nama_kategori')->get();

        return view('admin.products.create', compact('events', 'categories'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $data = $this->extractProductData($request);
            $data['foto_produk'] = $this->replacePublicFile($request, 'foto_produk', null, 'products');
            $data['size_chart'] = $this->replacePublicFile($request, 'size_chart', null, 'products/size-charts');
            $data['status_katalog'] = $data['status_katalog'] ?? 'aktif';
            $data['is_po_open'] = $request->boolean('is_po_open', true);

            $product = Product::create($data);
            $product->categories()->sync($request->input('categories', []));

            $this->syncVariantsAndDetails($request, $product);
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        $product->load([
            'categories',
            'variants' => fn ($query) => $query->active()->with([
                'details' => fn ($d) => $d->active()->withCount('orderItems'),
            ]),
        ]);

        $events = Event::orderBy('tanggal_mulai', 'desc')->get();
        $categories = Category::orderBy('nama_kategori')->get();

        return view('admin.products.edit', compact('product', 'events', 'categories'));
    }

    public function update(StoreProductRequest $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product) {
            $data = $this->extractProductData($request);
            $data['foto_produk'] = $this->replacePublicFile($request, 'foto_produk', $product->foto_produk, 'products');
            $data['size_chart'] = $this->replacePublicFile($request, 'size_chart', $product->size_chart, 'products/size-charts');
            $data['status_katalog'] = $data['status_katalog'] ?? $product->status_katalog;
            $data['is_po_open'] = $request->boolean('is_po_open');

            $product->update($data);
            $product->categories()->sync($request->input('categories', []));

            $this->syncVariantsAndDetails($request, $product);
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function updateProductQuantities(Request $request, Product $product): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'details' => ['required', 'array', 'min:1'],
            'details.*.is_unlimited' => ['nullable', 'boolean'],
            'details.*.sisa_quantity' => ['nullable', 'integer', 'min:0'],
            'details.*.terpakai_awal' => ['nullable', 'integer', 'min:0'],
        ], [
            'details.*.sisa_quantity.min' => 'Sisa stok minimal 0.',
        ]);

        $validator->after(function ($validator) use ($request) {
            foreach ($request->input('details', []) as $detailId => $row) {
                $isUnlimited = filter_var($row['is_unlimited'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $sisa = $row['sisa_quantity'] ?? null;

                if (! $isUnlimited && ($sisa === null || $sisa === '')) {
                    $validator->errors()->add(
                        "details.{$detailId}.sisa_quantity",
                        'Isi sisa stok (minimal 0) atau centang Tanpa Batas.'
                    );
                }
            }
        });

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('quantity_modal_product_id', $product->id);
        }

        $rows = $validator->validated()['details'];

        try {
            DB::transaction(function () use ($product, $rows) {
                $details = $product->variantDetails()
                    ->where('product_variant_details.is_active', true)
                    ->whereIn('product_variant_details.id', array_keys($rows))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($rows as $detailId => $row) {
                    $detail = $details->get((int) $detailId);
                    if (! $detail) {
                        continue;
                    }

                    $isUnlimited = filter_var($row['is_unlimited'] ?? false, FILTER_VALIDATE_BOOLEAN);

                    if (
                        ! $isUnlimited
                        && array_key_exists('terpakai_awal', $row)
                        && $row['terpakai_awal'] !== null
                        && (int) $row['terpakai_awal'] !== $detail->quantity_terpakai
                    ) {
                        throw ValidationException::withMessages([
                            "details.{$detailId}.sisa_quantity" => "Pesanan untuk {$detail->spesifikasi} baru berubah (dipesan: {$detail->quantity_terpakai}). Muat ulang halaman lalu coba lagi.",
                        ]);
                    }

                    $detail->update([
                        'quantity' => $isUnlimited ? null : $detail->quantity_terpakai + (int) $row['sisa_quantity'],
                    ]);
                }
            });
        } catch (ValidationException $exception) {
            return back()
                ->withErrors($exception->errors())
                ->withInput()
                ->with('quantity_modal_product_id', $product->id);
        }

        return back()->with('success', "Sisa stok untuk {$product->nama_produk} berhasil diperbarui.");
    }

    public function archive(Product $product): RedirectResponse
    {
        $newStatus = $product->status_katalog === 'aktif' ? 'diarsipkan' : 'aktif';
        $product->update(['status_katalog' => $newStatus]);

        return back()->with('success', "Status produk diubah menjadi {$newStatus}.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk berhasil dihapus (soft delete) tanpa menghilangkan riwayat transaksi.');
    }

    private function extractProductData(StoreProductRequest $request): array
    {
        $data = $request->safe()->except([
            'categories',
            'variants',
            'foto_produk',
            'size_chart',
            'ikuti_jadwal_event',
            'is_po_open',
        ]);

        $data['event_id'] = ! empty($data['event_id']) ? (int) $data['event_id'] : null;

        // Produk General selalu tanpa jadwal; Produk Event yang mencentang ikut jadwal menyimpan NULL (inherit Event)
        if ($data['event_id'] === null || $request->boolean('ikuti_jadwal_event')) {
            $data['tanggal_buka_po'] = null;
            $data['tanggal_tutup_po'] = null;
        }

        return $data;
    }

    private function syncVariantsAndDetails(StoreProductRequest $request, Product $product): void
    {
        $keptVariantIds = [];

        foreach ($request->input('variants', []) as $vIndex => $variantData) {
            $variantPayload = ['nama_varian' => trim($variantData['nama_varian'])];

            if (! empty($variantData['id'])) {
                $variant = $product->variants()->active()->findOrFail($variantData['id']);
                $variantPayload['foto_varian'] = $this->replacePublicFile(
                    $request,
                    "variants.{$vIndex}.foto_varian",
                    $variant->foto_varian,
                    'products/variants'
                );
                $variant->update($variantPayload);
            } else {
                $variantPayload['foto_varian'] = $this->replacePublicFile(
                    $request,
                    "variants.{$vIndex}.foto_varian",
                    null,
                    'products/variants'
                );
                $variantPayload['is_active'] = true;
                $variant = $product->variants()->create($variantPayload);
            }

            $keptVariantIds[] = $variant->id;
            $this->syncVariantDetails($variant, $vIndex, $variantData['details'] ?? []);
        }

        // Ambil variant aktif yang dihapus Admin dari form
        $removedVariants = $product->variants()
            ->active()
            ->whereNotIn('id', $keptVariantIds)
            ->with('details')
            ->get();

        foreach ($removedVariants as $removedVariant) {
            $details = $removedVariant->details;
            $detailIds = $details->pluck('id');

            if ($detailIds->isNotEmpty()) {
                DB::table('cart_items')
                    ->whereIn('product_variant_detail_id', $detailIds)
                    ->delete();
            }

            $hasAnyOrder = $details->contains(fn ($detail) => $detail->orderItems()->exists());

            if (! $hasAnyOrder) {
                $removedVariant->details()->delete();

                if ($removedVariant->foto_varian) {
                    Storage::disk('public')->delete($removedVariant->foto_varian);
                }

                $removedVariant->delete();
                continue;
            }

            // Ada >= 1 detail yang pernah masuk order_items -> arsipkan satu arah
            $removedVariant->update(['is_active' => false]);

            foreach ($details as $detail) {
                if ($detail->orderItems()->exists()) {
                    $detail->update(['is_active' => false]);
                } else {
                    $detail->delete();
                }
            }
        }
    }

    private function syncVariantDetails(ProductVariant $variant, int|string $vIndex, array $detailsInput): void
    {
        $keptDetailIds = [];

        foreach ($detailsInput as $dIndex => $detailData) {
            $isUnlimited = filter_var($detailData['is_unlimited'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $basePayload = [
                'spesifikasi' => trim($detailData['spesifikasi']),
                'harga_asli' => (int) $detailData['harga_asli'],
                'harga_promo' => ($detailData['harga_promo'] ?? '') !== '' ? (int) $detailData['harga_promo'] : null,
                'berat_gram' => (int) $detailData['berat_gram'],
            ];

            if (! empty($detailData['id'])) {
                $detail = $variant->details()->active()->lockForUpdate()->findOrFail($detailData['id']);

                if (
                    ! $isUnlimited
                    && array_key_exists('terpakai_awal', $detailData)
                    && $detailData['terpakai_awal'] !== null
                    && $detailData['terpakai_awal'] !== ''
                    && (int) $detailData['terpakai_awal'] !== $detail->quantity_terpakai
                ) {
                    throw ValidationException::withMessages([
                        "variants.{$vIndex}.details.{$dIndex}.sisa_quantity" => "Pesanan untuk {$detail->spesifikasi} baru berubah (dipesan: {$detail->quantity_terpakai}). Muat ulang halaman lalu coba lagi.",
                    ]);
                }

                $basePayload['quantity'] = $isUnlimited
                    ? null
                    : $detail->quantity_terpakai + (int) $detailData['sisa_quantity'];

                $detail->update($basePayload);
                $keptDetailIds[] = $detail->id;
            } else {
                $basePayload['quantity'] = $isUnlimited ? null : (int) $detailData['sisa_quantity'];
                $basePayload['quantity_terpakai'] = 0;
                $basePayload['is_active'] = true;

                $newDetail = $variant->details()->create($basePayload);
                $keptDetailIds[] = $newDetail->id;
            }
        }

        // Ambil detail aktif yang dihapus Admin dari form
        $removedDetails = $variant->details()
            ->active()
            ->whereNotIn('id', $keptDetailIds)
            ->get();

        if ($removedDetails->isNotEmpty()) {
            DB::table('cart_items')
                ->whereIn('product_variant_detail_id', $removedDetails->pluck('id'))
                ->delete();
        }

        foreach ($removedDetails as $removedDetail) {
            if ($removedDetail->orderItems()->exists()) {
                $removedDetail->update(['is_active' => false]);
            } else {
                $removedDetail->delete();
            }
        }
    }

    private function replacePublicFile(Request $request, string $field, ?string $oldPath, string $directory): ?string
    {
        if (! $request->hasFile($field)) {
            return $oldPath;
        }

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return $request->file($field)->store($directory, 'public');
    }

    private function applyPoStatusFilter($query, string $poStatus): void
    {
        $now = now();

        $activeBase = function ($q) use ($now) {
            $q->where('status_katalog', 'aktif')
                ->where('is_po_open', true)
                ->where(function ($eventQ) {
                    $eventQ->whereNull('event_id')
                        ->orWhereHas('event', fn ($ev) => $ev->where('is_po_open', true));
                })
                ->where(function ($closeQ) use ($now) {
                    $closeQ->where('tanggal_tutup_po', '>=', $now)
                        ->orWhere(function ($inheritClose) use ($now) {
                            $inheritClose->whereNull('tanggal_tutup_po')
                                ->where(function ($evClose) use ($now) {
                                    $evClose->whereNull('event_id')
                                        ->orWhereHas('event', fn ($ev) => $ev->where('tanggal_berakhir', '>=', $now)->orWhereNull('tanggal_berakhir'));
                                });
                        });
                });
        };

        $openCond = function ($q) use ($activeBase, $now) {
            $activeBase($q);
            $q->where(function ($openStart) use ($now) {
                $openStart->where('tanggal_buka_po', '<=', $now)
                    ->orWhere(function ($inheritStart) use ($now) {
                        $inheritStart->whereNull('tanggal_buka_po')
                            ->where(function ($evStart) use ($now) {
                                $evStart->whereNull('event_id')
                                    ->orWhereHas('event', fn ($ev) => $ev->where('tanggal_mulai', '<=', $now)->orWhereNull('tanggal_mulai'));
                            });
                    });
            })->where(function ($stockQ) {
                $stockQ->whereDoesntHave('variantDetails', fn ($d) => $d->where('product_variant_details.is_active', true))
                    ->orWhereHas('variantDetails', function ($d) {
                        $d->where('product_variant_details.is_active', true)
                            ->where(function ($qtyQ) {
                                $qtyQ->whereNull('product_variant_details.quantity')
                                    ->orWhereColumn('product_variant_details.quantity', '>', 'product_variant_details.quantity_terpakai');
                            });
                    });
            });
        };

        $comingSoonCond = function ($q) use ($activeBase, $now) {
            $activeBase($q);
            $q->where(function ($futureStart) use ($now) {
                $futureStart->where('tanggal_buka_po', '>', $now)
                    ->orWhere(function ($inheritStart) use ($now) {
                        $inheritStart->whereNull('tanggal_buka_po')
                            ->whereHas('event', fn ($ev) => $ev->where('tanggal_mulai', '>', $now));
                    });
            });
        };

        match ($poStatus) {
            'open' => $query->where($openCond),
            'coming_soon' => $query->where($comingSoonCond),
            'closed' => $query->whereNot(function ($notQ) use ($openCond, $comingSoonCond) {
                $notQ->where($openCond)->orWhere($comingSoonCond);
            }),
            default => null,
        };
    }
}