<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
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
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $cartItems = session('cart', []);
        if (empty($cartItems)) {
            return redirect()->route('customer.cart.index')
                ->with('error', 'Keranjang belanja masih kosong. Pilih produk terlebih dahulu sebelum checkout.');
        }

        $userAddresses = UserAddress::where('user_id', $request->user()->id)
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
        $canUseOts = ! $hasMixedCart;

        $eventNames = $eventIds->isNotEmpty()
            ? Event::whereIn('id', $eventIds)->pluck('nama_event')->values()
            : collect();

        $event = ($eventIds->count() === 1 && ! $hasGeneral)
            ? Event::find($eventIds->first())
            : ($eventIds->isEmpty()
                ? Event::whereDate('tanggal_mulai', '<=', now())
                    ->whereDate('tanggal_berakhir', '>=', now())
                    ->first()
                : null);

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

        // Nilai awal 0 sampai customer memilih alamat & layanan kurir real-time
        $ongkosKirim = 0;
        $adminFeeFlat = max(0, (int) config('midtrans.admin_fee_flat', 0));
        $adminFeePercent = max(0.0, (float) config('midtrans.admin_fee_percent', 0));

        return view('customer.checkout.index', compact(
            'cartItems',
            'userAddresses',
            'event',
            'eventNames',
            'hasGeneral',
            'hasMultipleEvents',
            'hasMixedEventAndGeneral',
            'hasMixedCart',
            'canUseOts',
            'subtotal',
            'ongkosKirim',
            'totalBeratGram',
            'adminFeeFlat',
            'adminFeePercent'
        ));
    }

    public function store(Request $request, RajaOngkirService $rajaOngkir): RedirectResponse
    {
        $cart = session('cart', []);
        if (empty($cart)) {
            return redirect()->route('customer.cart.index')
                ->with('error', 'Keranjang belanja masih kosong.');
        }

        $validated = $request->validate([
            'metode_pemenuhan' => ['required', 'in:ekspedisi,ots_event'],
            'user_address_id' => ['required_if:metode_pemenuhan,ekspedisi', 'nullable', 'integer', 'exists:user_addresses,id'],
            'kurir' => ['required_if:metode_pemenuhan,ekspedisi', 'nullable', 'string', 'max:30'],
            'layanan_kurir' => ['required_if:metode_pemenuhan,ekspedisi', 'nullable', 'string', 'max:50'],
        ], [
            'user_address_id.required_if' => 'Pilih alamat pengiriman terlebih dahulu untuk metode ekspedisi.',
            'kurir.required_if' => 'Pilih kurir pengiriman terlebih dahulu.',
            'layanan_kurir.required_if' => 'Pilih layanan kurir terlebih dahulu (mis. REG / EZ / Pos Reguler).',
        ]);

        $user = $request->user();
        $metode = $validated['metode_pemenuhan'];
        $address = null;

        // Urutkan ID detail untuk mencegah database deadlock saat transaksi bersamaan (FIFO)
        ksort($cart);
        $detailIds = array_map('intval', array_keys($cart));

        $estimatedWeight = 0;
        $ongkir = 0;
        $kurir = null;
        $layananKurir = null;
        $estimasiPengiriman = null;

        // Validasi ongkir real-time di luar DB::transaction() agar tidak menahan lockForUpdate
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

                if ($metode === 'ots_event' && $isMixedCart) {
                    throw ValidationException::withMessages([
                        'metode_pemenuhan' => 'Keranjang mencampur produk beda event atau Event dengan Katalog General. Pisahkan pesanan untuk pengambilan di Booth OTS, atau pilih pengiriman Ekspedisi.',
                    ]);
                }

                $eventId = ($uniqueEventIds->count() === 1 && ! $hasGeneral) ? $uniqueEventIds->first() : null;
                $biayaAdmin = MidtransService::calculateAdminFee($subtotal + $ongkir);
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

                    // Kunci alokasi stok PO secara FIFO (termasuk Tanpa Batas agar angka Dipesan akurat)
                    $lockedDetail->increment('quantity_terpakai', $entry['qty']);
                }

                OrderStatusLog::create([
                    'order_id' => $order->id,
                    'changed_by' => $user->id,
                    'status_lama' => null,
                    'status_baru' => 'menunggu_pembayaran',
                    'keterangan' => 'Pesanan dibuat oleh pelanggan. Stok detail produk dikunci sementara selama 1 jam menunggu pembayaran.',
                ]);

                return $order;
            });
        } catch (ValidationException $e) {
            if (isset($e->errors()['cart'])) {
                return redirect()->route('customer.cart.index')
                    ->with('error', collect($e->errors()['cart'])->first());
            }

            throw $e;
        }

        session()->forget('cart');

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