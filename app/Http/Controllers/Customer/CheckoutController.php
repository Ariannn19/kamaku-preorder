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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    private const DEFAULT_ONGKIR = 15000;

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

        $eventIds = $details
            ->pluck('variant.product.event_id')
            ->filter()
            ->unique()
            ->values();

        $event = $eventIds->count() === 1
            ? Event::find($eventIds->first())
            : Event::whereDate('tanggal_mulai', '<=', now())
                ->whereDate('tanggal_berakhir', '>=', now())
                ->first();

        $ongkosKirim = self::DEFAULT_ONGKIR;

        return view('customer.checkout.index', compact(
            'cartItems',
            'userAddresses',
            'event',
            'ongkosKirim'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $cart = session('cart', []);
        if (empty($cart)) {
            return redirect()->route('customer.cart.index')
                ->with('error', 'Keranjang belanja masih kosong.');
        }

        $validated = $request->validate([
            'metode_pemenuhan' => ['required', 'in:ekspedisi,ots_event'],
            'user_address_id' => ['required_if:metode_pemenuhan,ekspedisi', 'nullable', 'integer', 'exists:user_addresses,id'],
            'kurir' => ['required_if:metode_pemenuhan,ekspedisi', 'nullable', 'string', 'max:50'],
        ], [
            'user_address_id.required_if' => 'Pilih alamat pengiriman terlebih dahulu untuk metode ekspedisi.',
            'kurir.required_if' => 'Pilih kurir pengiriman terlebih dahulu.',
        ]);

        $user = $request->user();
        $metode = $validated['metode_pemenuhan'];
        $address = null;

        if ($metode === 'ekspedisi') {
            $address = UserAddress::where('user_id', $user->id)
                ->findOrFail($validated['user_address_id']);
        }

        // Urutkan ID detail untuk mencegah database deadlock saat transaksi bersamaan (FIFO)
        ksort($cart);
        $detailIds = array_map('intval', array_keys($cart));

        try {
            $order = DB::transaction(function () use ($cart, $detailIds, $user, $metode, $address, $validated): Order {
                $lockedDetails = ProductVariantDetail::with('variant.product.event')
                    ->whereIn('id', $detailIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $subtotal = 0;
                $preparedItems = [];
                $eventIds = collect();

                foreach ($cart as $detailId => $item) {
                    $detail = $lockedDetails->get((int) $detailId);
                    $variant = $detail?->variant;
                    $product = $variant?->product;
                    $qty = max(1, (int) ($item['qty'] ?? 1));

                    if (! $detail || ! $variant || ! $product || $product->status_katalog !== 'aktif' || $product->po_status !== 'open') {
                        $nama = $item['nama_produk'] ?? 'Produk';
                        throw ValidationException::withMessages([
                            'cart' => "Periode pre-order untuk {$nama} sudah ditutup atau produk tidak lagi tersedia.",
                        ]);
                    }

                    if (! empty($product->maks_qty_per_order) && $qty > (int) $product->maks_qty_per_order) {
                        throw ValidationException::withMessages([
                            'cart' => "Jumlah {$product->nama_produk} melebihi batas maksimal {$product->maks_qty_per_order} pcs per pesanan.",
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
                    }

                    $hargaAsli = (int) $detail->harga_asli;
                    $hargaSatuan = (int) ($detail->harga_promo ?? $detail->harga_asli);
                    $beratGram = (int) $detail->berat_gram;
                    $subtotalItem = $hargaSatuan * $qty;
                    $subtotal += $subtotalItem;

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

                $uniqueEventIds = $eventIds->unique()->values();
                if ($metode === 'ots_event' && $uniqueEventIds->count() > 1) {
                    throw ValidationException::withMessages([
                        'metode_pemenuhan' => 'Item di keranjang berasal dari event yang berbeda. Pisahkan pesanan untuk pengambilan di Booth OTS.',
                    ]);
                }

                $eventId = $uniqueEventIds->count() === 1 ? $uniqueEventIds->first() : null;
                $ongkir = $metode === 'ekspedisi' ? self::DEFAULT_ONGKIR : 0;

                $order = Order::create([
                    'kode_pesanan' => 'KMK-'.now()->format('YmdHis').'-'.random_int(10, 99),
                    'user_id' => $user->id,
                    'event_id' => $eventId,
                    'metode_pemenuhan' => $metode,
                    'snapshot_nama_penerima' => $address?->nama_penerima,
                    'snapshot_no_telepon' => $address?->no_telepon,
                    'snapshot_alamat_lengkap' => $address
                        ? "{$address->alamat_rincian}, Kel. {$address->kelurahan_desa}, Kec. {$address->kecamatan}, {$address->kota_kabupaten}, {$address->provinsi}"
                        : null,
                    'snapshot_kode_pos' => $address?->kode_pos,
                    'kurir' => $metode === 'ekspedisi' ? $validated['kurir'] : null,
                    'subtotal' => $subtotal,
                    'ongkos_kirim' => $ongkir,
                    'total_bayar' => $subtotal + $ongkir,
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
