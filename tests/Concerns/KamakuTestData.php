<?php

namespace Tests\Concerns;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantDetail;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

trait KamakuTestData
{
    protected function createUser(string $role = 'customer', array $overrides = []): User
    {
        return User::forceCreate(array_merge([
            'name' => ucfirst($role).' '.Str::random(5),
            'email' => strtolower($role).'.'.Str::lower(Str::random(8)).'@example.com',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
            'role' => $role,
        ], $overrides));
    }

    protected function createCategory(array $overrides = []): Category
    {
        $name = $overrides['nama_kategori'] ?? 'Batik '.Str::random(5);

        return Category::forceCreate(array_merge([
            'nama_kategori' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
        ], $overrides));
    }

    protected function createEvent(array $overrides = []): Event
    {
        return Event::forceCreate(array_merge([
            'nama_event' => 'Event Batik '.Str::random(4),
            'deskripsi' => 'Deskripsi acara pameran batik Kamaku.',
            'tanggal_mulai' => now()->subDay()->startOfDay(),
            'tanggal_berakhir' => now()->addDays(14)->endOfDay(),
            'lokasi_booth_ots' => 'Booth A-12 Bandung',
            'banner_event' => 'events/banners/default.jpg',
            'is_po_open' => true,
        ], $overrides));
    }

    protected function createProduct(array $overrides = []): Product
    {
        return Product::forceCreate(array_merge([
            'event_id' => null,
            'nama_produk' => 'Kemeja Batik Kamaku '.Str::random(4),
            'narasi' => 'Narasi lengkap produk pre-order Kamaku.',
            'isi_paket' => '1 pcs kemeja batik + kemasan eksklusif.',
            'tagline' => 'Batik modern siap tampil',
            'estimasi_produksi' => '14 hari kerja',
            'foto_produk' => null,
            'size_chart' => null,
            'tanggal_buka_po' => now()->subHour(),
            'tanggal_tutup_po' => now()->addDays(7),
            'is_po_open' => true,
            'status_katalog' => 'aktif',
        ], $overrides));
    }

    protected function createVariant(Product $product, array $overrides = []): ProductVariant
    {
        return ProductVariant::forceCreate(array_merge([
            'product_id' => $product->id,
            'nama_varian' => 'Hitam Sogan',
            'foto_varian' => null,
            'is_active' => true,
        ], $overrides));
    }

    protected function createVariantDetail(ProductVariant $variant, array $overrides = []): ProductVariantDetail
    {
        return ProductVariantDetail::forceCreate(array_merge([
            'product_variant_id' => $variant->id,
            'spesifikasi' => 'Ukuran L',
            'harga_asli' => 200000,
            'harga_promo' => null,
            'berat_gram' => 300,
            'quantity' => 10,
            'quantity_terpakai' => 0,
            'is_active' => true,
        ], $overrides));
    }

    /**
     * @return array{0: Product, 1: ProductVariant, 2: ProductVariantDetail, 3: Category}
     */
    protected function createProductBundle(
        array $productOverrides = [],
        array $detailOverrides = [],
        array $variantOverrides = [],
        array $categoryOverrides = []
    ): array {
        $category = $this->createCategory($categoryOverrides);
        $product = $this->createProduct($productOverrides);
        $product->categories()->sync([$category->id]);

        $variant = $this->createVariant($product, $variantOverrides);
        $detail = $this->createVariantDetail($variant, $detailOverrides);

        return [$product, $variant, $detail, $category];
    }

    protected function createAddress(User $user, array $overrides = []): UserAddress
    {
        return UserAddress::forceCreate(array_merge([
            'user_id' => $user->id,
            'label_alamat' => 'Rumah',
            'nama_penerima' => 'Budi Santoso',
            'no_telepon' => '081234567890',
            'rajaongkir_destination_id' => 12345,
            'provinsi' => 'Jawa Barat',
            'kota_kabupaten' => 'Kota Bandung',
            'kecamatan' => 'Coblong',
            'kelurahan_desa' => 'Lebaksiliwangi',
            'kode_pos' => '40132',
            'alamat_rincian' => 'Jl. Ganesha No. 10',
            'is_default' => true,
        ], $overrides));
    }

    protected function addCartItem(User $user, ProductVariantDetail $detail, int $qty = 1): CartItem
    {
        return CartItem::forceCreate([
            'user_id' => $user->id,
            'product_variant_detail_id' => $detail->id,
            'qty' => $qty,
        ]);
    }

    protected function createOrderWithItem(
        User $user,
        ProductVariantDetail $detail,
        int $qty = 1,
        array $orderOverrides = [],
        bool $reserveQuota = false
    ): Order {
        $detail->loadMissing('variant.product');
        $variant = $detail->variant;
        $product = $variant->product;

        $hargaAsli = (int) $detail->harga_asli;
        $hargaSatuan = ($detail->harga_promo !== null && (int) $detail->harga_promo < $hargaAsli)
            ? (int) $detail->harga_promo
            : $hargaAsli;
        $subtotal = $orderOverrides['subtotal'] ?? ($hargaSatuan * $qty);
        $metode = $orderOverrides['metode_pemenuhan'] ?? 'ekspedisi';
        $ongkir = $orderOverrides['ongkos_kirim'] ?? ($metode === 'ots_event' ? 0 : 20000);
        $biayaAdmin = $orderOverrides['biaya_admin_midtrans'] ?? 0;
        $totalBayar = $orderOverrides['total_bayar'] ?? ($subtotal + $ongkir + $biayaAdmin);

        $order = Order::forceCreate(array_merge([
            'kode_pesanan' => 'KMK-'.strtoupper(Str::random(10)),
            'user_id' => $user->id,
            'event_id' => $product->event_id,
            'metode_pemenuhan' => $metode,
            'snapshot_nama_penerima' => 'Budi Santoso',
            'snapshot_no_telepon' => '081234567890',
            'snapshot_alamat_lengkap' => $metode === 'ots_event'
                ? null
                : 'Jl. Ganesha No. 10, Kel. Lebaksiliwangi, Kec. Coblong, Kota Bandung, Jawa Barat',
            'snapshot_kode_pos' => $metode === 'ots_event' ? null : '40132',
            'total_berat_gram' => (int) $detail->berat_gram * $qty,
            'kurir' => $metode === 'ots_event' ? null : 'jne',
            'layanan_kurir' => $metode === 'ots_event' ? null : 'REG',
            'estimasi_pengiriman' => $metode === 'ots_event' ? null : '2-3',
            'nomor_resi' => null,
            'subtotal' => $subtotal,
            'ongkos_kirim' => $ongkir,
            'biaya_admin_midtrans' => $biayaAdmin,
            'total_bayar' => $totalBayar,
            'payment_status' => 'pending',
            'snap_token' => null,
            'midtrans_transaction_id' => null,
            'metode_pembayaran' => $this->activePaymentMethod(),
            'payment_expired_at' => now()->addHour(),
            'paid_at' => null,
            'order_status' => 'menunggu_pembayaran',
            'estimasi_selesai' => null,
            'catatan_admin' => null,
        ], $orderOverrides));

        OrderItem::forceCreate([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_detail_id' => $detail->id,
            'snapshot_nama_produk' => $product->nama_produk,
            'snapshot_varian' => $variant->nama_varian,
            'snapshot_spesifikasi' => $detail->spesifikasi,
            'snapshot_harga_asli' => $hargaAsli,
            'snapshot_harga_satuan' => $hargaSatuan,
            'snapshot_berat_gram' => (int) $detail->berat_gram,
            'qty' => $qty,
            'subtotal_item' => $hargaSatuan * $qty,
        ]);

        if ($reserveQuota) {
            $detail->increment('quantity_terpakai', $qty);
        }

        return $order;
    }

    protected function activePaymentMethod(): string
    {
        $methods = array_filter(
            (array) config('midtrans.payment_methods', []),
            fn (array $method): bool => (bool) ($method['active'] ?? false)
        );

        return (string) (array_key_first($methods) ?? 'qris');
    }

    protected function customerRedirectTarget(): string
    {
        $frontendUrl = rtrim((string) config('app.frontend_url'), '/');

        return $frontendUrl !== '' ? $frontendUrl : route('home');
    }
}
