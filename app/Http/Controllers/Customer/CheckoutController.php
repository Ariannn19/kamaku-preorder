<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\ProductVariantDetail;
use App\Models\UserAddress;
use App\Services\MidtransService;
use App\Services\RajaOngkirService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $userId = $request->user()->id;
        $rawCartRows = CartItem::with('variantDetail.variant.product.event')
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get();

        if ($rawCartRows->isEmpty()) {
            session()->forget('checkout_selected_items');

            return redirect()->route('customer.cart.index')
                ->with('error', 'Keranjang belanja masih kosong. Pilih produk terlebih dahulu sebelum checkout.');
        }

        $requestedIds = $request->has('selected_items')
            ? array_values(array_unique(array_map('intval', (array) $request->input('selected_items', []))))
            : (array) session('checkout_selected_items', []);

        if (! empty($requestedIds)) {
            $selectedRows = $rawCartRows->whereIn('product_variant_detail_id', $requestedIds)->values();
            if ($selectedRows->isEmpty()) {
                session()->forget('checkout_selected_items');

                return redirect()->route('customer.cart.index')
                    ->with('error', 'Item yang dipilih sudah tidak ada di keranjang. Silakan pilih ulang.');
            }
        } else {
            $selectedRows = $rawCartRows;
        }

        session([
            'checkout_selected_items' => $selectedRows
                ->pluck('product_variant_detail_id')
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all(),
        ]);

        $cartItems = [];
        foreach ($selectedRows as $row) {
            $detail = $row->variantDetail;
            $variant = $detail?->variant;
            $product = $variant?->product;
            if (! $detail || ! $variant || ! $product) {
                return redirect()->route('customer.cart.index')
                    ->with('error', 'Sebagian item di keranjang sudah tidak tersedia. Silakan periksa kembali keranjang kamu sebelum checkout.');
            }

            $hargaAsli = (int) $detail->harga_asli;
            $hargaSatuan = ($detail->harga_promo !== null && (int) $detail->harga_promo < $hargaAsli)
                ? (int) $detail->harga_promo
                : $hargaAsli;

            $cartItems[$detail->id] = [
                'detail_id' => $detail->id,
                'variant_id' => $variant->id,
                'product_id' => $product->id,
                'nama_produk' => $product->nama_produk,
                'nama_varian' => $variant->nama_varian,
                'spesifikasi' => $detail->spesifikasi,
                'harga_asli' => $hargaAsli,
                'harga_satuan' => $hargaSatuan,
                'berat_gram' => (int) $detail->berat_gram,
                'qty' => max(1, (int) $row->qty),
                'gambar' => $variant->foto_varian ?? $product->foto_produk,
                'event_nama' => $product->event?->nama_event,
            ];
        }

        $userAddresses = UserAddress::where('user_id', $userId)
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        $details = ProductVariantDetail::with('variant.product.event')
            ->whereIn('id', array_keys($cartItems))
            ->get();

        if ($details->count() < count($cartItems)) {
            return redirect()->route('customer.cart.index')
                ->with('error', 'Sebagian item di keranjang sudah tidak tersedia. Silakan periksa kembali keranjang kamu sebelum checkout.');
        }

        $inactiveItem = $details->first(
            fn (ProductVariantDetail $detail): bool => ! $detail->is_active
                || ! $detail->variant
                || ! $detail->variant->is_active
                || ! $detail->variant->product
        );

        if ($inactiveItem) {
            $nama = $inactiveItem->variant?->product?->nama_produk ?? 'Produk';
            $varian = $inactiveItem->variant?->nama_varian;
            $labelItem = $varian
                ? "{$nama} ({$varian} / {$inactiveItem->spesifikasi})"
                : "{$nama} ({$inactiveItem->spesifikasi})";

            return redirect()->route('customer.cart.index')
                ->with('error', "Varian atau spesifikasi {$labelItem} sudah dinonaktifkan. Silakan hapus item tersebut dari keranjang sebelum checkout.");
        }

        $eventIds = $details
            ->pluck('variant.product.event_id')
            ->filter()
            ->unique()
            ->values();

        $hasGeneral = $details->contains(
            fn (ProductVariantDetail $detail): bool => $detail->variant?->product?->event_id === null
        );
        $hasMultipleEvents = $eventIds->count() > 1;
        $hasMixedEventAndGeneral = $eventIds->isNotEmpty() && $hasGeneral;
        $hasMixedCart = $hasMultipleEvents || $hasMixedEventAndGeneral;

        if ($hasMixedCart) {
            return redirect()->route('customer.cart.index')
                ->with('error', 'Checkout hanya bisa untuk produk dari event yang sama atau sesama produk General. Centang salah satu grup terlebih dahulu.');
        }

        $eventNames = $eventIds->isNotEmpty()
            ? Event::whereIn('id', $eventIds)->pluck('nama_event')->values()
            : collect();

        $isGeneralOnly = $hasGeneral && $eventIds->isEmpty();

        $event = ($eventIds->count() === 1 && ! $hasGeneral)
            ? Event::find($eventIds->first())
            : null;

        $canUseOts = ! $hasMixedCart
            && $event !== null
            && (bool) $event->is_ots_available;

        $subtotal = (int) $details->sum(function (ProductVariantDetail $detail) use ($cartItems): int {
            $qty = max(1, (int) ($cartItems[$detail->id]['qty'] ?? 1));
            $hargaAsli = (int) $detail->harga_asli;
            $hargaPromo = $detail->harga_promo !== null ? (int) $detail->harga_promo : null;
            $hargaSatuan = ($hargaPromo !== null && $hargaPromo < $hargaAsli) ? $hargaPromo : $hargaAsli;

            return $hargaSatuan * $qty;
        });

        $totalBeratGram = (int) $details->sum(function (ProductVariantDetail $detail) use ($cartItems): int {
            $qty = max(1, (int) ($cartItems[$detail->id]['qty'] ?? 1));

            return (int) $detail->berat_gram * $qty;
        });

        $ongkosKirim = 0;
        $paymentMethods = array_filter(
            (array) config('midtrans.payment_methods', []),
            fn (array $method): bool => (bool) ($method['active'] ?? false)
        );

        return view('customer.checkout.index', compact(
            'cartItems',
            'userAddresses',
            'event',
            'eventNames',
            'hasGeneral',
            'isGeneralOnly',
            'hasMultipleEvents',
            'hasMixedEventAndGeneral',
            'hasMixedCart',
            'canUseOts',
            'subtotal',
            'ongkosKirim',
            'totalBeratGram',
            'paymentMethods'
        ));
    }

    public function store(Request $request, RajaOngkirService $rajaOngkir): RedirectResponse
    {
        $user = $request->user();
        $selectedIds = array_values(array_unique(array_map('intval', (array) session('checkout_selected_items', []))));

        $cartQuery = CartItem::with('variantDetail.variant.product')
            ->where('user_id', $user->id);

        if (! empty($selectedIds)) {
            $cartQuery->whereIn('product_variant_detail_id', $selectedIds);
        }

        $cartRows = $cartQuery->orderBy('product_variant_detail_id')->get();
        if ($cartRows->isEmpty()) {
            session()->forget('checkout_selected_items');

            return redirect()->route('customer.cart.index')
                ->with('error', 'Keranjang belanja masih kosong atau item yang dipilih sudah tidak tersedia.');
        }

        $cart = [];
        foreach ($cartRows as $row) {
            $cart[(int) $row->product_variant_detail_id] = [
                'qty' => max(1, (int) $row->qty),
                'nama_produk' => $row->variantDetail?->variant?->product?->nama_produk ?? 'Produk',
            ];
        }

        $activePaymentKeys = array_keys(array_filter(
            (array) config('midtrans.payment_methods', []),
            fn (array $method): bool => (bool) ($method['active'] ?? false)
        ));

        $validated = $request->validate([
            'metode_pemenuhan' => ['required', 'in:ekspedisi,ots_event'],
            'metode_pembayaran' => ['required', 'string', Rule::in($activePaymentKeys)],
            'user_address_id' => ['required_if:metode_pemenuhan,ekspedisi', 'nullable', 'integer', 'exists:user_addresses,id'],
            'kurir' => ['required_if:metode_pemenuhan,ekspedisi', 'nullable', 'string', 'max:30'],
            'layanan_kurir' => ['required_if:metode_pemenuhan,ekspedisi', 'nullable', 'string', 'max:50'],
        ], [
            'metode_pembayaran.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'metode_pembayaran.in' => 'Metode pembayaran yang dipilih tidak valid atau sedang tidak aktif.',
            'user_address_id.required_if' => 'Pilih alamat pengiriman terlebih dahulu untuk metode ekspedisi.',
            'kurir.required_if' => 'Pilih kurir pengiriman terlebih dahulu.',
            'layanan_kurir.required_if' => 'Pilih layanan kurir terlebih dahulu (mis. REG / EZ / Pos Reguler).',
        ]);

        $metode = $validated['metode_pemenuhan'];
        $metodePembayaran = $validated['metode_pembayaran'];
        $address = null;

        ksort($cart);
        $detailIds = array_map('intval', array_keys($cart));

        $estimatedWeight = 0;
        $ongkir = 0;
        $kurir = null;
        $layananKurir = null;
        $estimasiPengiriman = null;

        if ($metode === 'ekspedisi') {
            $address = UserAddress::where('user_id', $user->id)
                ->findOrFail($validated['user_address_id']);

            if (! $address->rajaongkir_destination_id) {
                throw ValidationException::withMessages([
                    'user_address_id' => 'Alamat ini belum terhubung ke data wilayah RajaOngkir. Silakan perbarui alamat terlebih dahulu.',
                ]);
            }

            $weightMap = ProductVariantDetail::whereIn('id', $detailIds)
                ->pluck('berat_gram', 'id');

            foreach ($cart as $detailId => $item) {
                $qty = max(1, (int) ($item['qty'] ?? 1));
                $estimatedWeight += (int) ($weightMap[(int) $detailId] ?? 0) * $qty;
            }

            if ($estimatedWeight <= 0) {
                return redirect()->route('customer.cart.index')
                    ->with('error', 'Berat produk di keranjang tidak valid. Periksa kembali item belanja Anda.');
            }

            try {
                $selectedShipping = $rajaOngkir->resolveSelectedService(
                    (int) $address->rajaongkir_destination_id,
                    $estimatedWeight,
                    $validated['kurir'],
                    $validated['layanan_kurir']
                );
            } catch (\Throwable $e) {
                report($e);

                throw ValidationException::withMessages([
                    'kurir' => 'Gagal memverifikasi ongkos kirim saat ini. Silakan coba beberapa saat lagi.',
                ]);
            }

            if (! $selectedShipping) {
                throw ValidationException::withMessages([
                    'layanan_kurir' => 'Layanan kurir yang dipilih tidak tersedia untuk alamat atau berat ini. Silakan pilih ulang.',
                ]);
            }

            $ongkir = (int) $selectedShipping['cost'];
            $kurir = $selectedShipping['code'];
            $layananKurir = $selectedShipping['service'];
            $estimasiPengiriman = $selectedShipping['etd'];
        }

        try {
            $order = DB::transaction(function () use (
                $cart,
                $detailIds,
                $user,
                $metode,
                $metodePembayaran,
                $address,
                $estimatedWeight,
                $ongkir,
                $kurir,
                $layananKurir,
                $estimasiPengiriman
            ): Order {
                $lockedDetails = ProductVariantDetail::with('variant.product.event')
                    ->whereIn('id', $detailIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $subtotal = 0;
                $totalBeratGram = 0;
                $preparedItems = [];
                $eventIds = collect();
                $hasGeneral = false;

                foreach ($cart as $detailId => $item) {
                    $detail = $lockedDetails->get((int) $detailId);
                    $variant = $detail?->variant;
                    $product = $variant?->product;
                    $qty = max(1, (int) ($item['qty'] ?? 1));

                    if (! $detail || ! $variant || ! $product) {
                        $nama = $item['nama_produk'] ?? 'Produk';
                        throw ValidationException::withMessages([
                            'cart' => "Produk {$nama} tidak lagi tersedia di katalog.",
                        ]);
                    }

                    if (! $variant->is_active || ! $detail->is_active) {
                        throw ValidationException::withMessages([
                            'cart' => "Varian atau spesifikasi {$product->nama_produk} ({$variant->nama_varian} / {$detail->spesifikasi}) sudah tidak aktif. Silakan hapus item tersebut dari keranjang.",
                        ]);
                    }

                    if ($product->status_katalog !== 'aktif' || $product->po_status !== 'open') {
                        $nama = $product->nama_produk;
                        throw ValidationException::withMessages([
                            'cart' => "Periode pre-order untuk {$nama} sudah ditutup atau produk tidak lagi tersedia.",
                        ]);
                    }

                    if ($detail->quantity !== null) {
                        $sisaStok = max(0, (int) $detail->quantity - (int) $detail->quantity_terpakai);
                        if ($qty > $sisaStok) {
                            $pesanStok = $sisaStok > 0
                                ? "Sisa stok {$product->nama_produk} ({$variant->nama_varian} / {$detail->spesifikasi}) tinggal {$sisaStok} pcs."
                                : "Stok pre-order untuk {$product->nama_produk} ({$variant->nama_varian} / {$detail->spesifikasi}) baru saja habis.";

                            throw ValidationException::withMessages([
                                'cart' => $pesanStok,
                            ]);
                        }
                    }

                    if ($product->event_id !== null) {
                        $eventIds->push($product->event_id);
                    } else {
                        $hasGeneral = true;
                    }

                    $hargaAsli = (int) $detail->harga_asli;
                    $hargaPromo = $detail->harga_promo !== null ? (int) $detail->harga_promo : null;
                    $hargaSatuan = ($hargaPromo !== null && $hargaPromo < $hargaAsli) ? $hargaPromo : $hargaAsli;
                    $beratGram = (int) $detail->berat_gram;
                    $subtotalItem = $hargaSatuan * $qty;

                    $subtotal += $subtotalItem;
                    $totalBeratGram += $beratGram * $qty;

                    $preparedItems[] = [
                        'detail' => $detail,
                        'variant' => $variant,
                        'product' => $product,
                        'harga_asli' => $hargaAsli,
                        'harga_satuan' => $hargaSatuan,
                        'berat_gram' => $beratGram,
                        'qty' => $qty,
                        'subtotal_item' => $subtotalItem,
                    ];
                }

                if ($metode === 'ekspedisi' && $totalBeratGram !== $estimatedWeight) {
                    throw ValidationException::withMessages([
                        'cart' => 'Berat item di keranjang berubah. Silakan ulangi pemilihan ongkos kirim.',
                    ]);
                }

                $uniqueEventIds = $eventIds->unique()->values();
                $isMixedCart = $uniqueEventIds->count() > 1 || ($uniqueEventIds->isNotEmpty() && $hasGeneral);

                if ($isMixedCart) {
                    throw ValidationException::withMessages([
                        'cart' => 'Checkout hanya bisa untuk produk dari event yang sama atau sesama produk General. Centang salah satu grup terlebih dahulu.',
                    ]);
                }

                $eventId = ($uniqueEventIds->count() === 1 && ! $hasGeneral) ? $uniqueEventIds->first() : null;

                if ($metode === 'ots_event') {
                    if ($eventId === null) {
                        throw ValidationException::withMessages([
                            'metode_pemenuhan' => 'Pengambilan di Booth OTS hanya tersedia untuk produk Event.',
                        ]);
                    }

                    $otsEvent = Event::find($eventId);
                    if (! $otsEvent || ! $otsEvent->is_ots_available) {
                        throw ValidationException::withMessages([
                            'metode_pemenuhan' => 'Pengambilan di Booth OTS untuk event ini sudah tidak tersedia.',
                        ]);
                    }
                }

                $biayaAdmin = MidtransService::calculateAdminFee($subtotal + $ongkir, $metodePembayaran);
                $totalBayar = $subtotal + $ongkir + $biayaAdmin;

                $order = Order::create([
                    'kode_pesanan' => 'KMK-'.now()->format('YmdHis').'-'.random_int(10, 99),
                    'user_id' => $user->id,
                    'event_id' => $eventId,
                    'metode_pemenuhan' => $metode,
                    'snapshot_nama_penerima' => $address?->nama_penerima ?? $user->name,
                    'snapshot_no_telepon' => $address?->no_telepon ?? ($user->phone ?: '-'),
                    'snapshot_alamat_lengkap' => $address
                        ? "{$address->alamat_rincian}, Kel. {$address->kelurahan_desa}, Kec. {$address->kecamatan}, {$address->kota_kabupaten}, {$address->provinsi}"
                        : null,
                    'snapshot_kode_pos' => $address?->kode_pos,
                    'total_berat_gram' => $totalBeratGram,
                    'kurir' => $metode === 'ekspedisi' ? $kurir : null,
                    'layanan_kurir' => $metode === 'ekspedisi' ? $layananKurir : null,
                    'estimasi_pengiriman' => $metode === 'ekspedisi' ? $estimasiPengiriman : null,
                    'subtotal' => $subtotal,
                    'ongkos_kirim' => $ongkir,
                    'biaya_admin_midtrans' => $biayaAdmin,
                    'total_bayar' => $totalBayar,
                    'payment_status' => 'pending',
                    'metode_pembayaran' => $metodePembayaran,
                    'payment_expired_at' => now()->addHour(),
                    'order_status' => 'menunggu_pembayaran',
                ]);

                foreach ($preparedItems as $entry) {
                    /** @var ProductVariantDetail $lockedDetail */
                    $lockedDetail = $entry['detail'];
                    $variant = $entry['variant'];
                    $product = $entry['product'];

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_variant_detail_id' => $lockedDetail->id,
                        'snapshot_nama_produk' => $product->nama_produk,
                        'snapshot_varian' => $variant->nama_varian,
                        'snapshot_spesifikasi' => $lockedDetail->spesifikasi,
                        'snapshot_harga_asli' => $entry['harga_asli'],
                        'snapshot_harga_satuan' => $entry['harga_satuan'],
                        'snapshot_berat_gram' => $entry['berat_gram'],
                        'qty' => $entry['qty'],
                        'subtotal_item' => $entry['subtotal_item'],
                    ]);

                    $lockedDetail->increment('quantity_terpakai', $entry['qty']);
                }

                OrderStatusLog::create([
                    'order_id' => $order->id,
                    'changed_by' => $user->id,
                    'status_lama' => null,
                    'status_baru' => 'menunggu_pembayaran',
                    'keterangan' => 'Pesanan dibuat oleh pelanggan. Stok detail produk dikunci sementara selama 1 jam menunggu pembayaran.',
                ]);

                CartItem::where('user_id', $user->id)
                    ->whereIn('product_variant_detail_id', $detailIds)
                    ->delete();

                return $order;
            });
        } catch (ValidationException $e) {
            if (isset($e->errors()['cart'])) {
                return redirect()->route('customer.cart.index')
                    ->with('error', collect($e->errors()['cart'])->first());
            }

            throw $e;
        }

        session()->forget('checkout_selected_items');

        try {
            if (config('midtrans.server_key')) {
                app(MidtransService::class)->createSnapToken($order);
            }
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('customer.orders.index')
                ->with('success', 'Pesanan dibuat, namun token pembayaran Midtrans gagal dibuat: '.$e->getMessage());
        }

        return redirect()->route('customer.orders.index', ['pay' => $order->kode_pesanan])
            ->with('success', 'Pesanan berhasil dibuat! Silakan selesaikan pembayaran.');
    }
}
