<?php

namespace Database\Seeders;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun 3 role (password semua akun: "password")
        User::create([
            'name' => 'Owner KamaKu',
            'email' => 'owner@kamaku.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'phone' => '081111111111',
            'role' => 'owner',
        ]);

        $admin = User::create([
            'name' => 'Admin KamaKu',
            'email' => 'admin@kamaku.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'phone' => '082222222222',
            'role' => 'admin',
        ]);

        $customerA = User::create([
            'name' => 'Customer A',
            'email' => 'customer@kamaku.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'phone' => '083333333333',
            'role' => 'customer',
        ]);

        $customerB = User::create([
            'name' => 'Customer B',
            'email' => 'customer2@kamaku.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'phone' => '084444444444',
            'role' => 'customer',
        ]);

        // Buku alamat (rajaongkir_destination_id dummy V2)
        UserAddress::create([
            'user_id' => $customerA->id,
            'label_alamat' => 'Rumah',
            'nama_penerima' => 'Customer A',
            'no_telepon' => '083333333333',
            'rajaongkir_destination_id' => 17505,
            'provinsi' => 'Jawa Barat',
            'kota_kabupaten' => 'Kota Bandung',
            'kecamatan' => 'Coblong',
            'kelurahan_desa' => 'Dago',
            'kode_pos' => '40135',
            'alamat_rincian' => 'Jl. Ir. H. Juanda No. 10',
            'is_default' => true,
        ]);

        UserAddress::create([
            'user_id' => $customerA->id,
            'label_alamat' => 'Kantor',
            'nama_penerima' => 'Customer A',
            'no_telepon' => '083333333333',
            'rajaongkir_destination_id' => 17473,
            'provinsi' => 'DKI Jakarta',
            'kota_kabupaten' => 'Kota Jakarta Selatan',
            'kecamatan' => 'Kebayoran Baru',
            'kelurahan_desa' => 'Senayan',
            'kode_pos' => '12190',
            'alamat_rincian' => 'Jl. Jenderal Sudirman Kav. 52',
            'is_default' => false,
        ]);

        UserAddress::create([
            'user_id' => $customerB->id,
            'label_alamat' => 'Rumah',
            'nama_penerima' => 'Customer B',
            'no_telepon' => '084444444444',
            'rajaongkir_destination_id' => 31555,
            'provinsi' => 'DI Yogyakarta',
            'kota_kabupaten' => 'Kota Yogyakarta',
            'kecamatan' => 'Gondokusuman',
            'kelurahan_desa' => 'Kotabaru',
            'kode_pos' => '55224',
            'alamat_rincian' => 'Jl. Suroto No. 18',
            'is_default' => true,
        ]);

        // Master kategori jenis barang
        $catOuter = Category::create(['nama_kategori' => 'Outer', 'slug' => 'outer']);
        $catBlouse = Category::create(['nama_kategori' => 'Blouse', 'slug' => 'blouse']);
        $catShirt = Category::create(['nama_kategori' => 'Shirt', 'slug' => 'shirt']);
        $catDress = Category::create(['nama_kategori' => 'Dress', 'slug' => 'dress']);
        $catPants = Category::create(['nama_kategori' => 'Pants', 'slug' => 'pants']);
        $catTumbler = Category::create(['nama_kategori' => 'Tumbler', 'slug' => 'tumbler']);
        $catToteBag = Category::create(['nama_kategori' => 'Tote Bag', 'slug' => 'tote-bag']);

        // Master event
        $eventTpJazz = Event::create([
            'nama_event' => 'The Papandayan Jazz Fest 2026',
            'deskripsi' => 'Kolaborasi official merchandise TPJazz X KamaKu dengan konsep effortless luxury dan sustainability.',
            'tanggal_mulai' => now()->subDays(2)->startOfDay(),
            'tanggal_berakhir' => now()->addDays(14)->endOfDay(),
            'lokasi_booth_ots' => 'Booth Official Merchandise KamaKu, The Papandayan Hotel Bandung',
            'is_po_open' => true,
        ]);

        $eventPasarSeni = Event::create([
            'nama_event' => 'Pasar Seni Bandung 2026',
            'deskripsi' => 'Koleksi edisi terbatas KamaKu khusus pameran seni dan kriya lokal Bandung.',
            'tanggal_mulai' => now()->subDay()->startOfDay(),
            'tanggal_berakhir' => now()->addDays(10)->endOfDay(),
            'lokasi_booth_ots' => 'Selasar Utama Booth B-12, Kawasan Ganesa Bandung',
            'is_po_open' => true,
        ]);

        Event::create([
            'nama_event' => 'Bandung Craft Expo 2026',
            'deskripsi' => 'Pameran kriya tekstil Nusantara yang telah selesai dilaksanakan.',
            'tanggal_mulai' => now()->subDays(30)->startOfDay(),
            'tanggal_berakhir' => now()->subDays(15)->endOfDay(),
            'lokasi_booth_ots' => 'Hall A Trans Convention Centre Bandung',
            'is_po_open' => false,
        ]);

        // Produk 1: Event TPJazz (open, detail asimetris per warna)
        $produkTumbler = Product::create([
            'event_id' => $eventTpJazz->id,
            'nama_produk' => 'Tumbler KamaKu Edisi TPJazz',
            'narasi' => 'Tumbler stainless insulated edisi terbatas kolaborasi TPJazz 2026.',
            'isi_paket' => '1x Tumbler KamaKu, 1x Box Eksklusif',
            'tagline' => 'Edisi Kolaborasi Terbatas',
            'estimasi_produksi' => '14-21 hari kerja',
            'tanggal_buka_po' => null,
            'tanggal_tutup_po' => null,
            'is_po_open' => true,
            'status_katalog' => 'aktif',
        ]);
        $produkTumbler->categories()->attach([$catTumbler->id]);

        $varKuning = $produkTumbler->variants()->create(['nama_varian' => 'Kuning']);
        $detTumblerKuning750 = $varKuning->details()->create([
            'spesifikasi' => '750 ml',
            'harga_asli' => 185000,
            'harga_promo' => 165000,
            'berat_gram' => 350,
            'quantity' => 15,
            'quantity_terpakai' => 2,
        ]);
        $detTumblerKuning800 = $varKuning->details()->create([
            'spesifikasi' => '800 ml',
            'harga_asli' => 210000,
            'harga_promo' => null,
            'berat_gram' => 400,
            'quantity' => 10,
            'quantity_terpakai' => 1,
        ]);

        $varMerah = $produkTumbler->variants()->create(['nama_varian' => 'Merah']);
        $detTumblerMerah1000 = $varMerah->details()->create([
            'spesifikasi' => '1000 ml',
            'harga_asli' => 240000,
            'harga_promo' => 215000,
            'berat_gram' => 500,
            'quantity' => 5,
            'quantity_terpakai' => 5,
        ]);

        // Produk 2: General (selalu open, multi-tag kategori)
        $produkKemeja = Product::create([
            'event_id' => null,
            'nama_produk' => 'Kemeja Shibori KamaKu Reguler',
            'narasi' => 'Kemeja batik shibori berbahan katun serat alam untuk pemakaian kasual maupun outer.',
            'isi_paket' => '1x Kemeja Shibori KamaKu',
            'tagline' => 'Effortless Luxury & Conscious Fashion',
            'estimasi_produksi' => '14 hari kerja',
            'tanggal_buka_po' => null,
            'tanggal_tutup_po' => null,
            'is_po_open' => true,
            'status_katalog' => 'aktif',
        ]);
        $produkKemeja->categories()->attach([$catShirt->id, $catOuter->id]);

        $varIndigo = $produkKemeja->variants()->create(['nama_varian' => 'Indigo Alam']);
        $detKemejaIndigoM = $varIndigo->details()->create([
            'spesifikasi' => 'M',
            'harga_asli' => 385000,
            'harga_promo' => 345000,
            'berat_gram' => 300,
            'quantity' => 20,
            'quantity_terpakai' => 1,
        ]);
        $detKemejaIndigoL = $varIndigo->details()->create([
            'spesifikasi' => 'L',
            'harga_asli' => 385000,
            'harga_promo' => null,
            'berat_gram' => 320,
            'quantity' => 15,
            'quantity_terpakai' => 2,
        ]);

        $varSogan = $produkKemeja->variants()->create(['nama_varian' => 'Sogan Cokelat']);
        $detKemejaSoganAll = $varSogan->details()->create([
            'spesifikasi' => 'All Size',
            'harga_asli' => 395000,
            'harga_promo' => null,
            'berat_gram' => 350,
            'quantity' => null,
            'quantity_terpakai' => 1,
        ]);

        // Produk 3: Event Pasar Seni (open, untuk uji beda event)
        $produkToteBag = Product::create([
            'event_id' => $eventPasarSeni->id,
            'nama_produk' => 'Tote Bag Kanvas Pasar Seni',
            'narasi' => 'Tote bag kanvas tebal dengan aksen kain shibori jahit tangan.',
            'isi_paket' => '1x Tote Bag Kanvas KamaKu',
            'tagline' => 'Kriya Lokal Ramah Lingkungan',
            'estimasi_produksi' => '10 hari kerja',
            'tanggal_buka_po' => null,
            'tanggal_tutup_po' => null,
            'is_po_open' => true,
            'status_katalog' => 'aktif',
        ]);
        $produkToteBag->categories()->attach([$catToteBag->id]);

        $varCream = $produkToteBag->variants()->create(['nama_varian' => 'Broken White']);
        $detToteCreamStd = $varCream->details()->create([
            'spesifikasi' => 'Standard',
            'harga_asli' => 150000,
            'harga_promo' => 125000,
            'berat_gram' => 250,
            'quantity' => 25,
            'quantity_terpakai' => 3,
        ]);

        // Produk 4: Event TPJazz (override jadwal -> coming_soon)
        $produkScarf = Product::create([
            'event_id' => $eventTpJazz->id,
            'nama_produk' => 'Scarf Shibori Limited TPJazz',
            'narasi' => 'Scarf katun voal pewarna alam yang dibuka pada gelombang kedua TPJazz.',
            'isi_paket' => '1x Scarf Shibori, 1x Pouch Kain',
            'tagline' => 'Segera Hadir',
            'estimasi_produksi' => '14 hari kerja',
            'tanggal_buka_po' => now()->addDays(2)->startOfDay(),
            'tanggal_tutup_po' => now()->addDays(12)->endOfDay(),
            'is_po_open' => true,
            'status_katalog' => 'aktif',
        ]);
        $produkScarf->categories()->attach([$catOuter->id]);

        $varSage = $produkScarf->variants()->create(['nama_varian' => 'Sage Alam']);
        $varSage->details()->create([
            'spesifikasi' => '110 x 110 cm',
            'harga_asli' => 175000,
            'harga_promo' => null,
            'berat_gram' => 150,
            'quantity' => 20,
            'quantity_terpakai' => 0,
        ]);

        // Produk 5: Event TPJazz ditutup manual secara individual
        $produkBlouseClosed = Product::create([
            'event_id' => $eventTpJazz->id,
            'nama_produk' => 'Riori Blouse Batik Shibori',
            'narasi' => 'Blouse katun dengan variasi batik shibori karya kolaborasi pengrajin lokal.',
            'isi_paket' => '1x Riori Blouse Batik Shibori',
            'tagline' => 'Batch PO Ditutup',
            'estimasi_produksi' => '14 hari kerja',
            'tanggal_buka_po' => null,
            'tanggal_tutup_po' => null,
            'is_po_open' => false,
            'status_katalog' => 'aktif',
        ]);
        $produkBlouseClosed->categories()->attach([$catBlouse->id]);

        $varTerra = $produkBlouseClosed->variants()->create(['nama_varian' => 'Terracotta']);
        $varTerra->details()->create([
            'spesifikasi' => 'All Size',
            'harga_asli' => 360000,
            'harga_promo' => null,
            'berat_gram' => 280,
            'quantity' => 15,
            'quantity_terpakai' => 0,
        ]);

        // Produk 6: General diarsipkan (tersembunyi dari katalog publik)
        $produkArsip = Product::create([
            'event_id' => null,
            'nama_produk' => 'Dress Shibori Arsip 2025',
            'narasi' => 'Koleksi dress musiman yang sudah diarsipkan.',
            'isi_paket' => '1x Dress Shibori',
            'tagline' => 'Arsip Koleksi',
            'estimasi_produksi' => '21 hari kerja',
            'tanggal_buka_po' => null,
            'tanggal_tutup_po' => null,
            'is_po_open' => false,
            'status_katalog' => 'diarsipkan',
        ]);
        $produkArsip->categories()->attach([$catDress->id, $catPants->id]);

        $varNavy = $produkArsip->variants()->create(['nama_varian' => 'Navy']);
        $varNavy->details()->create([
            'spesifikasi' => 'All Size',
            'harga_asli' => 450000,
            'harga_promo' => null,
            'berat_gram' => 420,
            'quantity' => 10,
            'quantity_terpakai' => 0,
        ]);

        // Keranjang dummy: Customer A campur Event + General, Customer B 1 Event tunggal
        CartItem::create([
            'user_id' => $customerA->id,
            'product_variant_detail_id' => $detTumblerKuning750->id,
            'qty' => 1,
        ]);
        CartItem::create([
            'user_id' => $customerA->id,
            'product_variant_detail_id' => $detKemejaIndigoM->id,
            'qty' => 1,
        ]);
        CartItem::create([
            'user_id' => $customerB->id,
            'product_variant_detail_id' => $detToteCreamStd->id,
            'qty' => 2,
        ]);

        // Order 1: Event TPJazz, Ekspedisi, settlement -> diproduksi
        $order1 = Order::create([
            'kode_pesanan' => 'KMK-20261218-0001',
            'user_id' => $customerA->id,
            'event_id' => $eventTpJazz->id,
            'metode_pemenuhan' => 'ekspedisi',
            'snapshot_nama_penerima' => 'Customer A',
            'snapshot_no_telepon' => '083333333333',
            'snapshot_alamat_lengkap' => 'Jl. Ir. H. Juanda No. 10, Dago, Coblong, Kota Bandung, Jawa Barat',
            'snapshot_kode_pos' => '40135',
            'total_berat_gram' => 1100,
            'kurir' => 'JNE',
            'layanan_kurir' => 'REG',
            'estimasi_pengiriman' => '2-3 hari',
            'subtotal' => 540000,
            'ongkos_kirim' => 18000,
            'biaya_admin_midtrans' => 3906,
            'total_bayar' => 561906,
            'payment_status' => 'settlement',
            'snap_token' => 'dummy-snap-0001',
            'midtrans_transaction_id' => 'mt-trx-20261218-0001',
            'metode_pembayaran' => 'qris',
            'payment_expired_at' => now()->subHours(5),
            'paid_at' => now()->subHours(6)->addMinutes(12),
            'order_status' => 'diproduksi',
            'estimasi_selesai' => now()->addDays(14)->toDateString(),
            'catatan_admin' => 'Masuk batch produksi pertama TPJazz.',
        ]);

        OrderItem::create([
            'order_id' => $order1->id,
            'product_id' => $produkTumbler->id,
            'product_variant_detail_id' => $detTumblerKuning750->id,
            'snapshot_nama_produk' => $produkTumbler->nama_produk,
            'snapshot_varian' => 'Kuning',
            'snapshot_spesifikasi' => '750 ml',
            'snapshot_harga_asli' => 185000,
            'snapshot_harga_satuan' => 165000,
            'snapshot_berat_gram' => 350,
            'qty' => 2,
            'subtotal_item' => 330000,
        ]);
        OrderItem::create([
            'order_id' => $order1->id,
            'product_id' => $produkTumbler->id,
            'product_variant_detail_id' => $detTumblerKuning800->id,
            'snapshot_nama_produk' => $produkTumbler->nama_produk,
            'snapshot_varian' => 'Kuning',
            'snapshot_spesifikasi' => '800 ml',
            'snapshot_harga_asli' => 210000,
            'snapshot_harga_satuan' => 210000,
            'snapshot_berat_gram' => 400,
            'qty' => 1,
            'subtotal_item' => 210000,
        ]);

        OrderStatusLog::create([
            'order_id' => $order1->id,
            'changed_by' => $customerA->id,
            'status_lama' => null,
            'status_baru' => 'menunggu_pembayaran',
            'keterangan' => 'Pesanan dibuat oleh pelanggan.',
        ]);
        OrderStatusLog::create([
            'order_id' => $order1->id,
            'changed_by' => null,
            'status_lama' => 'menunggu_pembayaran',
            'status_baru' => 'diproduksi',
            'keterangan' => 'Pembayaran QRIS terverifikasi otomatis melalui Webhook Midtrans.',
        ]);

        // Order 2: Event TPJazz, OTS, settlement -> siap_diambil
        $order2 = Order::create([
            'kode_pesanan' => 'KMK-20261218-0002',
            'user_id' => $customerB->id,
            'event_id' => $eventTpJazz->id,
            'metode_pemenuhan' => 'ots_event',
            'snapshot_nama_penerima' => 'Customer B',
            'snapshot_no_telepon' => '084444444444',
            'snapshot_alamat_lengkap' => null,
            'snapshot_kode_pos' => null,
            'total_berat_gram' => 0,
            'subtotal' => 1075000,
            'ongkos_kirim' => 0,
            'biaya_admin_midtrans' => 4000,
            'total_bayar' => 1079000,
            'payment_status' => 'settlement',
            'snap_token' => 'dummy-snap-0002',
            'midtrans_transaction_id' => 'mt-trx-20261218-0002',
            'metode_pembayaran' => 'bank_transfer:bca',
            'payment_expired_at' => now()->subDays(1),
            'paid_at' => now()->subDays(1)->subMinutes(40),
            'order_status' => 'siap_diambil',
            'estimasi_selesai' => now()->toDateString(),
            'catatan_admin' => 'Pesanan siap diambil di booth KamaKu The Papandayan.',
        ]);

        OrderItem::create([
            'order_id' => $order2->id,
            'product_id' => $produkTumbler->id,
            'product_variant_detail_id' => $detTumblerMerah1000->id,
            'snapshot_nama_produk' => $produkTumbler->nama_produk,
            'snapshot_varian' => 'Merah',
            'snapshot_spesifikasi' => '1000 ml',
            'snapshot_harga_asli' => 240000,
            'snapshot_harga_satuan' => 215000,
            'snapshot_berat_gram' => 500,
            'qty' => 5,
            'subtotal_item' => 1075000,
        ]);

        OrderStatusLog::create([
            'order_id' => $order2->id,
            'changed_by' => null,
            'status_lama' => 'menunggu_pembayaran',
            'status_baru' => 'diproduksi',
            'keterangan' => 'Pembayaran VA BCA terverifikasi melalui Webhook Midtrans.',
        ]);
        OrderStatusLog::create([
            'order_id' => $order2->id,
            'changed_by' => $admin->id,
            'status_lama' => 'diproduksi',
            'status_baru' => 'siap_diambil',
            'keterangan' => 'Barang sudah di-packing dan siap diambil di booth OTS.',
        ]);

        // Order 3: General, Ekspedisi, settlement -> dikirim (dengan resi)
        $order3 = Order::create([
            'kode_pesanan' => 'KMK-20261218-0003',
            'user_id' => $customerA->id,
            'event_id' => null,
            'metode_pemenuhan' => 'ekspedisi',
            'snapshot_nama_penerima' => 'Customer A',
            'snapshot_no_telepon' => '083333333333',
            'snapshot_alamat_lengkap' => 'Jl. Jenderal Sudirman Kav. 52, Senayan, Kebayoran Baru, Kota Jakarta Selatan, DKI Jakarta',
            'snapshot_kode_pos' => '12190',
            'total_berat_gram' => 650,
            'kurir' => 'SICEPAT',
            'layanan_kurir' => 'BEST',
            'estimasi_pengiriman' => '1-2 hari',
            'nomor_resi' => '004918273645',
            'subtotal' => 740000,
            'ongkos_kirim' => 22000,
            'biaya_admin_midtrans' => 15240,
            'total_bayar' => 777240,
            'payment_status' => 'settlement',
            'snap_token' => 'dummy-snap-0003',
            'midtrans_transaction_id' => 'mt-trx-20261218-0003',
            'metode_pembayaran' => 'gopay',
            'payment_expired_at' => now()->subDays(3),
            'paid_at' => now()->subDays(3)->subMinutes(50),
            'order_status' => 'dikirim',
            'estimasi_selesai' => now()->subDay()->toDateString(),
            'catatan_admin' => 'Resi sudah diinformasikan via WhatsApp.',
        ]);

        OrderItem::create([
            'order_id' => $order3->id,
            'product_id' => $produkKemeja->id,
            'product_variant_detail_id' => $detKemejaIndigoM->id,
            'snapshot_nama_produk' => $produkKemeja->nama_produk,
            'snapshot_varian' => 'Indigo Alam',
            'snapshot_spesifikasi' => 'M',
            'snapshot_harga_asli' => 385000,
            'snapshot_harga_satuan' => 345000,
            'snapshot_berat_gram' => 300,
            'qty' => 1,
            'subtotal_item' => 345000,
        ]);
        OrderItem::create([
            'order_id' => $order3->id,
            'product_id' => $produkKemeja->id,
            'product_variant_detail_id' => $detKemejaSoganAll->id,
            'snapshot_nama_produk' => $produkKemeja->nama_produk,
            'snapshot_varian' => 'Sogan Cokelat',
            'snapshot_spesifikasi' => 'All Size',
            'snapshot_harga_asli' => 395000,
            'snapshot_harga_satuan' => 395000,
            'snapshot_berat_gram' => 350,
            'qty' => 1,
            'subtotal_item' => 395000,
        ]);

        OrderStatusLog::create([
            'order_id' => $order3->id,
            'changed_by' => $admin->id,
            'status_lama' => 'diproduksi',
            'status_baru' => 'dikirim',
            'keterangan' => 'Pesanan dikirim via SICEPAT (BEST) dengan resi 004918273645.',
        ]);

        // Order 4: General, Ekspedisi, pending -> menunggu_pembayaran
        $order4 = Order::create([
            'kode_pesanan' => 'KMK-20261218-0004',
            'user_id' => $customerB->id,
            'event_id' => null,
            'metode_pemenuhan' => 'ekspedisi',
            'snapshot_nama_penerima' => 'Customer B',
            'snapshot_no_telepon' => '084444444444',
            'snapshot_alamat_lengkap' => 'Jl. Suroto No. 18, Kotabaru, Gondokusuman, Kota Yogyakarta, DI Yogyakarta',
            'snapshot_kode_pos' => '55224',
            'total_berat_gram' => 640,
            'kurir' => 'JNE',
            'layanan_kurir' => 'REG',
            'estimasi_pengiriman' => '2-3 hari',
            'subtotal' => 770000,
            'ongkos_kirim' => 15000,
            'biaya_admin_midtrans' => 5000,
            'total_bayar' => 790000,
            'payment_status' => 'pending',
            'snap_token' => 'dummy-snap-0004',
            'metode_pembayaran' => 'cstore:alfamart',
            'payment_expired_at' => now()->addMinutes(45),
            'paid_at' => null,
            'order_status' => 'menunggu_pembayaran',
        ]);

        OrderItem::create([
            'order_id' => $order4->id,
            'product_id' => $produkKemeja->id,
            'product_variant_detail_id' => $detKemejaIndigoL->id,
            'snapshot_nama_produk' => $produkKemeja->nama_produk,
            'snapshot_varian' => 'Indigo Alam',
            'snapshot_spesifikasi' => 'L',
            'snapshot_harga_asli' => 385000,
            'snapshot_harga_satuan' => 385000,
            'snapshot_berat_gram' => 320,
            'qty' => 2,
            'subtotal_item' => 770000,
        ]);

        OrderStatusLog::create([
            'order_id' => $order4->id,
            'changed_by' => $customerB->id,
            'status_lama' => null,
            'status_baru' => 'menunggu_pembayaran',
            'keterangan' => 'Pesanan dibuat, menunggu pembayaran dalam 60 menit.',
        ]);

        // Order 5: Event TPJazz, OTS, expire -> dibatalkan
        $order5 = Order::create([
            'kode_pesanan' => 'KMK-20261218-0005',
            'user_id' => $customerA->id,
            'event_id' => $eventTpJazz->id,
            'metode_pemenuhan' => 'ots_event',
            'snapshot_nama_penerima' => 'Customer A',
            'snapshot_no_telepon' => '083333333333',
            'snapshot_alamat_lengkap' => null,
            'snapshot_kode_pos' => null,
            'total_berat_gram' => 0,
            'subtotal' => 165000,
            'ongkos_kirim' => 0,
            'biaya_admin_midtrans' => 1155,
            'total_bayar' => 166155,
            'payment_status' => 'expire',
            'snap_token' => 'dummy-snap-0005',
            'midtrans_transaction_id' => 'mt-trx-20261218-0005',
            'metode_pembayaran' => 'qris',
            'payment_expired_at' => now()->subDays(2),
            'paid_at' => null,
            'order_status' => 'dibatalkan',
        ]);

        OrderItem::create([
            'order_id' => $order5->id,
            'product_id' => $produkTumbler->id,
            'product_variant_detail_id' => $detTumblerKuning750->id,
            'snapshot_nama_produk' => $produkTumbler->nama_produk,
            'snapshot_varian' => 'Kuning',
            'snapshot_spesifikasi' => '750 ml',
            'snapshot_harga_asli' => 185000,
            'snapshot_harga_satuan' => 165000,
            'snapshot_berat_gram' => 350,
            'qty' => 1,
            'subtotal_item' => 165000,
        ]);

        OrderStatusLog::create([
            'order_id' => $order5->id,
            'changed_by' => null,
            'status_lama' => 'menunggu_pembayaran',
            'status_baru' => 'dibatalkan',
            'keterangan' => 'Pembayaran kedaluwarsa via Webhook Midtrans, quantity dikembalikan.',
        ]);

        // Order 6: Event Pasar Seni, Ekspedisi, settlement -> selesai
        $order6 = Order::create([
            'kode_pesanan' => 'KMK-20261218-0006',
            'user_id' => $customerB->id,
            'event_id' => $eventPasarSeni->id,
            'metode_pemenuhan' => 'ekspedisi',
            'snapshot_nama_penerima' => 'Customer B',
            'snapshot_no_telepon' => '084444444444',
            'snapshot_alamat_lengkap' => 'Jl. Suroto No. 18, Kotabaru, Gondokusuman, Kota Yogyakarta, DI Yogyakarta',
            'snapshot_kode_pos' => '55224',
            'total_berat_gram' => 750,
            'kurir' => 'JNT',
            'layanan_kurir' => 'EZ',
            'estimasi_pengiriman' => '2-4 hari',
            'nomor_resi' => 'JP8819203847',
            'subtotal' => 375000,
            'ongkos_kirim' => 14000,
            'biaya_admin_midtrans' => 4000,
            'total_bayar' => 393000,
            'payment_status' => 'settlement',
            'snap_token' => 'dummy-snap-0006',
            'midtrans_transaction_id' => 'mt-trx-20261218-0006',
            'metode_pembayaran' => 'echannel',
            'payment_expired_at' => now()->subDays(5),
            'paid_at' => now()->subDays(5)->subMinutes(35),
            'order_status' => 'selesai',
            'estimasi_selesai' => now()->subDays(2)->toDateString(),
            'catatan_admin' => 'Paket sudah diterima dengan baik oleh pelanggan.',
        ]);

        OrderItem::create([
            'order_id' => $order6->id,
            'product_id' => $produkToteBag->id,
            'product_variant_detail_id' => $detToteCreamStd->id,
            'snapshot_nama_produk' => $produkToteBag->nama_produk,
            'snapshot_varian' => 'Broken White',
            'snapshot_spesifikasi' => 'Standard',
            'snapshot_harga_asli' => 150000,
            'snapshot_harga_satuan' => 125000,
            'snapshot_berat_gram' => 250,
            'qty' => 3,
            'subtotal_item' => 375000,
        ]);

        OrderStatusLog::create([
            'order_id' => $order6->id,
            'changed_by' => $admin->id,
            'status_lama' => 'dikirim',
            'status_baru' => 'selesai',
            'keterangan' => 'Pesanan diterima pelanggan dan dinyatakan selesai.',
        ]);

        // Order 7: Event TPJazz, Ekspedisi, settlement -> selesai (bulan lalu)
        $order7 = Order::create([
            'kode_pesanan' => 'KMK-20261218-0007',
            'user_id' => $customerA->id,
            'event_id' => $eventTpJazz->id,
            'metode_pemenuhan' => 'ekspedisi',
            'snapshot_nama_penerima' => 'Customer A',
            'snapshot_no_telepon' => '083333333333',
            'snapshot_alamat_lengkap' => 'Jl. Ir. H. Juanda No. 10, Dago, Coblong, Kota Bandung, Jawa Barat',
            'snapshot_kode_pos' => '40135',
            'total_berat_gram' => 1150,
            'kurir' => 'JNE',
            'layanan_kurir' => 'REG',
            'estimasi_pengiriman' => '2-3 hari',
            'nomor_resi' => 'JNE001234567890',
            'subtotal' => 585000,
            'ongkos_kirim' => 18000,
            'biaya_admin_midtrans' => 4000,
            'total_bayar' => 607000,
            'payment_status' => 'settlement',
            'snap_token' => 'dummy-snap-0007',
            'midtrans_transaction_id' => 'mt-trx-20261218-0007',
            'metode_pembayaran' => 'bank_transfer:bca',
            'payment_expired_at' => now()->subMonthNoOverflow()->setDay(15)->setTime(15, 0),
            'paid_at' => now()->subMonthNoOverflow()->setDay(15)->setTime(14, 30),
            'order_status' => 'selesai',
            'estimasi_selesai' => now()->subMonthNoOverflow()->setDay(25)->toDateString(),
            'catatan_admin' => 'Pesanan uji bulan lalu sudah diterima pelanggan.',
        ]);

        OrderItem::create([
            'order_id' => $order7->id,
            'product_id' => $produkTumbler->id,
            'product_variant_detail_id' => $detTumblerKuning750->id,
            'snapshot_nama_produk' => $produkTumbler->nama_produk,
            'snapshot_varian' => 'Kuning',
            'snapshot_spesifikasi' => '750 ml',
            'snapshot_harga_asli' => 185000,
            'snapshot_harga_satuan' => 165000,
            'snapshot_berat_gram' => 350,
            'qty' => 1,
            'subtotal_item' => 165000,
        ]);
        OrderItem::create([
            'order_id' => $order7->id,
            'product_id' => $produkTumbler->id,
            'product_variant_detail_id' => $detTumblerKuning800->id,
            'snapshot_nama_produk' => $produkTumbler->nama_produk,
            'snapshot_varian' => 'Kuning',
            'snapshot_spesifikasi' => '800 ml',
            'snapshot_harga_asli' => 210000,
            'snapshot_harga_satuan' => 210000,
            'snapshot_berat_gram' => 400,
            'qty' => 2,
            'subtotal_item' => 420000,
        ]);

        OrderStatusLog::create([
            'order_id' => $order7->id,
            'changed_by' => null,
            'status_lama' => 'menunggu_pembayaran',
            'status_baru' => 'diproduksi',
            'keterangan' => 'Pembayaran VA BCA terverifikasi melalui Webhook Midtrans.',
        ]);
        OrderStatusLog::create([
            'order_id' => $order7->id,
            'changed_by' => $admin->id,
            'status_lama' => 'dikirim',
            'status_baru' => 'selesai',
            'keterangan' => 'Pesanan diterima pelanggan dan dinyatakan selesai.',
        ]);

        // Order 8: Event Pasar Seni, OTS, settlement -> diproduksi (bulan ini)
        $order8 = Order::create([
            'kode_pesanan' => 'KMK-20261218-0008',
            'user_id' => $customerB->id,
            'event_id' => $eventPasarSeni->id,
            'metode_pemenuhan' => 'ots_event',
            'snapshot_nama_penerima' => 'Customer B',
            'snapshot_no_telepon' => '084444444444',
            'snapshot_alamat_lengkap' => null,
            'snapshot_kode_pos' => null,
            'total_berat_gram' => 0,
            'subtotal' => 250000,
            'ongkos_kirim' => 0,
            'biaya_admin_midtrans' => 1750,
            'total_bayar' => 251750,
            'payment_status' => 'settlement',
            'snap_token' => 'dummy-snap-0008',
            'midtrans_transaction_id' => 'mt-trx-20261218-0008',
            'metode_pembayaran' => 'qris',
            'payment_expired_at' => now()->addMinutes(45),
            'paid_at' => now()->subMinutes(15),
            'order_status' => 'diproduksi',
            'estimasi_selesai' => now()->addDays(10)->toDateString(),
            'catatan_admin' => 'Pesanan uji ambil di booth Pasar Seni.',
        ]);

        OrderItem::create([
            'order_id' => $order8->id,
            'product_id' => $produkToteBag->id,
            'product_variant_detail_id' => $detToteCreamStd->id,
            'snapshot_nama_produk' => $produkToteBag->nama_produk,
            'snapshot_varian' => 'Broken White',
            'snapshot_spesifikasi' => 'Standard',
            'snapshot_harga_asli' => 150000,
            'snapshot_harga_satuan' => 125000,
            'snapshot_berat_gram' => 250,
            'qty' => 2,
            'subtotal_item' => 250000,
        ]);

        OrderStatusLog::create([
            'order_id' => $order8->id,
            'changed_by' => $customerB->id,
            'status_lama' => null,
            'status_baru' => 'menunggu_pembayaran',
            'keterangan' => 'Pesanan dibuat oleh pelanggan.',
        ]);
        OrderStatusLog::create([
            'order_id' => $order8->id,
            'changed_by' => null,
            'status_lama' => 'menunggu_pembayaran',
            'status_baru' => 'diproduksi',
            'keterangan' => 'Pembayaran QRIS terverifikasi otomatis melalui Webhook Midtrans.',
        ]);

        // Order 9: General, Ekspedisi, pending -> menunggu_pembayaran
        $order9 = Order::create([
            'kode_pesanan' => 'KMK-20261218-0009',
            'user_id' => $customerA->id,
            'event_id' => null,
            'metode_pemenuhan' => 'ekspedisi',
            'snapshot_nama_penerima' => 'Customer A',
            'snapshot_no_telepon' => '083333333333',
            'snapshot_alamat_lengkap' => 'Jl. Jenderal Sudirman Kav. 52, Senayan, Kebayoran Baru, Kota Jakarta Selatan, DKI Jakarta',
            'snapshot_kode_pos' => '12190',
            'total_berat_gram' => 620,
            'kurir' => 'SICEPAT',
            'layanan_kurir' => 'BEST',
            'estimasi_pengiriman' => '1-2 hari',
            'subtotal' => 730000,
            'ongkos_kirim' => 22000,
            'biaya_admin_midtrans' => 15040,
            'total_bayar' => 767040,
            'payment_status' => 'pending',
            'snap_token' => 'dummy-snap-0009',
            'metode_pembayaran' => 'gopay',
            'payment_expired_at' => now()->addMinutes(45),
            'paid_at' => null,
            'order_status' => 'menunggu_pembayaran',
        ]);

        OrderItem::create([
            'order_id' => $order9->id,
            'product_id' => $produkKemeja->id,
            'product_variant_detail_id' => $detKemejaIndigoM->id,
            'snapshot_nama_produk' => $produkKemeja->nama_produk,
            'snapshot_varian' => 'Indigo Alam',
            'snapshot_spesifikasi' => 'M',
            'snapshot_harga_asli' => 385000,
            'snapshot_harga_satuan' => 345000,
            'snapshot_berat_gram' => 300,
            'qty' => 1,
            'subtotal_item' => 345000,
        ]);
        OrderItem::create([
            'order_id' => $order9->id,
            'product_id' => $produkKemeja->id,
            'product_variant_detail_id' => $detKemejaIndigoL->id,
            'snapshot_nama_produk' => $produkKemeja->nama_produk,
            'snapshot_varian' => 'Indigo Alam',
            'snapshot_spesifikasi' => 'L',
            'snapshot_harga_asli' => 385000,
            'snapshot_harga_satuan' => 385000,
            'snapshot_berat_gram' => 320,
            'qty' => 1,
            'subtotal_item' => 385000,
        ]);

        OrderStatusLog::create([
            'order_id' => $order9->id,
            'changed_by' => $customerA->id,
            'status_lama' => null,
            'status_baru' => 'menunggu_pembayaran',
            'keterangan' => 'Pesanan dibuat, menunggu pembayaran dalam 60 menit.',
        ]);

        // Order 10: General, Ekspedisi, settlement -> dikirim (bulan ini, multi-unit)
        $order10 = Order::create([
            'kode_pesanan' => 'KMK-20261218-0010',
            'user_id' => $customerB->id,
            'event_id' => null,
            'metode_pemenuhan' => 'ekspedisi',
            'snapshot_nama_penerima' => 'Customer B',
            'snapshot_no_telepon' => '084444444444',
            'snapshot_alamat_lengkap' => 'Jl. Suroto No. 18, Kotabaru, Gondokusuman, Kota Yogyakarta, DI Yogyakarta',
            'snapshot_kode_pos' => '55224',
            'total_berat_gram' => 1300,
            'kurir' => 'JNE',
            'layanan_kurir' => 'REG',
            'estimasi_pengiriman' => '2-3 hari',
            'nomor_resi' => 'JNE009876543210',
            'subtotal' => 1480000,
            'ongkos_kirim' => 20000,
            'biaya_admin_midtrans' => 30000,
            'total_bayar' => 1530000,
            'payment_status' => 'settlement',
            'snap_token' => 'dummy-snap-0010',
            'midtrans_transaction_id' => 'mt-trx-20261218-0010',
            'metode_pembayaran' => 'gopay',
            'payment_expired_at' => now()->startOfMonth()->addHour(),
            'paid_at' => now()->startOfMonth()->addMinutes(30),
            'order_status' => 'dikirim',
            'estimasi_selesai' => now()->addDays(14)->toDateString(),
            'catatan_admin' => 'Pesanan uji bulan ini dengan beberapa unit dan sudah dikirim.',
        ]);

        OrderItem::create([
            'order_id' => $order10->id,
            'product_id' => $produkKemeja->id,
            'product_variant_detail_id' => $detKemejaIndigoM->id,
            'snapshot_nama_produk' => $produkKemeja->nama_produk,
            'snapshot_varian' => 'Indigo Alam',
            'snapshot_spesifikasi' => 'M',
            'snapshot_harga_asli' => 385000,
            'snapshot_harga_satuan' => 345000,
            'snapshot_berat_gram' => 300,
            'qty' => 2,
            'subtotal_item' => 690000,
        ]);
        OrderItem::create([
            'order_id' => $order10->id,
            'product_id' => $produkKemeja->id,
            'product_variant_detail_id' => $detKemejaSoganAll->id,
            'snapshot_nama_produk' => $produkKemeja->nama_produk,
            'snapshot_varian' => 'Sogan Cokelat',
            'snapshot_spesifikasi' => 'All Size',
            'snapshot_harga_asli' => 395000,
            'snapshot_harga_satuan' => 395000,
            'snapshot_berat_gram' => 350,
            'qty' => 2,
            'subtotal_item' => 790000,
        ]);

        OrderStatusLog::create([
            'order_id' => $order10->id,
            'changed_by' => $customerB->id,
            'status_lama' => null,
            'status_baru' => 'menunggu_pembayaran',
            'keterangan' => 'Pesanan dibuat oleh pelanggan.',
        ]);
        OrderStatusLog::create([
            'order_id' => $order10->id,
            'changed_by' => null,
            'status_lama' => 'menunggu_pembayaran',
            'status_baru' => 'diproduksi',
            'keterangan' => 'Pembayaran GoPay terverifikasi otomatis melalui Webhook Midtrans.',
        ]);
        OrderStatusLog::create([
            'order_id' => $order10->id,
            'changed_by' => $admin->id,
            'status_lama' => 'diproduksi',
            'status_baru' => 'dikirim',
            'keterangan' => 'Pesanan dikirim via JNE (REG) dengan resi JNE009876543210.',
        ]);
    }
}
