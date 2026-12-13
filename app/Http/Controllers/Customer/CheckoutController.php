<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\ProductVariant;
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

        $variants = ProductVariant::with('product.event')
            ->whereIn('id', array_keys($cartItems))
            ->get();

        $eventIds = $variants
            ->pluck('product.event_id')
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

        // Urutkan ID varian untuk mencegah database deadlock saat transaksi bersamaan (FIFO)
        ksort($cart);
        $variantIds = array_map('intval', array_keys($cart));

        try {
            $order = DB::transaction(function () use ($cart, $variantIds, $user, $metode, $address, $validated): Order {
                $lockedVariants = ProductVariant::with('product.event')
                    ->whereIn('id', $variantIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $subtotal = 0.0;
                $preparedItems = [];
                $eventIds = collect();

                foreach ($cart as $variantId => $item) {
                    $variant = $lockedVariants->get((int) $variantId);
                    $product = $variant?->product;
                    $qty = max(1, (int) ($item['qty'] ?? 1));

                    if (! $variant || ! $product || $product->po_status !== 'open') {
                        $nama = $item['nama_produk'] ?? 'Produk';
                        throw ValidationException::withMessages([
                            'cart' => "Periode pre-order untuk {$nama} sudah ditutup atau produk tidak lagi tersedia.",
                        ]);
                    }

                    if ($product->maks_qty_per_order !== null && $product->maks_qty_per_order > 0 && $qty > $product->maks_qty_per_order) {
                        throw ValidationException::withMessages([
                            'cart' => "Jumlah {$product->nama_produk} melebihi batas maksimal {$product->maks_qty_per_order} pcs per pesanan.",
                        ]);
                    }

                    if ($variant->kuota_po !== null) {
                        $sisaKuota = max(0, $variant->kuota_po - $variant->kuota_terpakai);
                        if ($qty > $sisaKuota) {
                            $pesanStok = $sisaKuota > 0
                                ? "Sisa kuota {$product->nama_produk} ({$variant->warna} / {$variant->ukuran}) tinggal {$sisaKuota} pcs."
                                : "Kuota pre-order untuk {$product->nama_produk} ({$variant->warna} / {$variant->ukuran}) baru saja habis.";

                            throw ValidationException::withMessages([
                                'cart' => $pesanStok,
                            ]);
                        }
                    }

                    if ($product->event_id !== null) {
                        $eventIds->push($product->event_id);
                    }

                    $hargaSatuan = (float) $variant->harga_aktif;
                    $subtotalItem = $hargaSatuan * $qty;
                    $subtotal += $subtotalItem;

                    $preparedItems[] = [
                        'variant' => $variant,
                        'product' => $product,
                        'harga_satuan' => $hargaSatuan,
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
                    /** @var ProductVariant $lockedVariant */
                    $lockedVariant = $entry['variant'];
                    $product = $entry['product'];

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_variant_id' => $lockedVariant->id,
                        'snapshot_nama_produk' => $product->nama_produk,
                        'snapshot_warna' => $lockedVariant->warna ?? '-',
                        'snapshot_ukuran' => $lockedVariant->ukuran ?? '-',
                        'harga_satuan' => $entry['harga_satuan'],
                        'qty' => $entry['qty'],
                        'subtotal_item' => $entry['subtotal_item'],
                    ]);

                    // Kunci alokasi kuota PO secara FIFO saat checkout dibuat
                    $lockedVariant->increment('kuota_terpakai', $entry['qty']);
                }

                OrderStatusLog::create([
                    'order_id' => $order->id,
                    'changed_by' => $user->id,
                    'status_lama' => null,
                    'status_baru' => 'menunggu_pembayaran',
                    'keterangan' => 'Pesanan dibuat oleh pelanggan. Kuota varian dikunci sementara selama 1 jam menunggu pembayaran.',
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
