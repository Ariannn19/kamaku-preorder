<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Event;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun default untuk 3 role (password semua akun: "password")
        User::create([
            'name' => 'Owner',
            'email' => 'owner@kamaku.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'phone' => '081111111111',
            'role' => 'owner',
        ]);

        User::create([
            'name' => 'Admin',
            'email' => 'admin@kamaku.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'phone' => '082222222222',
            'role' => 'admin',
        ]);

        $customer = User::create([
            'name' => 'Customer A',
            'email' => 'customer@kamaku.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'phone' => '083333333333',
            'role' => 'customer',
        ]);

        // Alamat default milik Customer A (untuk uji checkout ekspedisi)
        UserAddress::create([
            'user_id' => $customer->id,
            'label_alamat' => 'Rumah',
            'nama_penerima' => 'Customer A',
            'no_telepon' => '083333333333',
            'provinsi' => 'Jawa Barat',
            'kota_kabupaten' => 'Kota Bandung',
            'kecamatan' => 'Coblong',
            'kelurahan_desa' => 'Dago',
            'kode_pos' => '40135',
            'alamat_rincian' => 'Jl. Ir. H. Juanda No. 10',
            'is_default' => true,
        ]);

        // Kategori produk sesuai katalog resmi KamaKu
        $catOuter = Category::create([
            'nama_kategori' => 'Outer',
            'slug' => 'outer',
        ]);

        $catBlouse = Category::create([
            'nama_kategori' => 'Blouse',
            'slug' => 'blouse',
        ]);

        $catShirt = Category::create([
            'nama_kategori' => 'Shirt',
            'slug' => 'shirt',
        ]);

        $catDress = Category::create([
            'nama_kategori' => 'Dress',
            'slug' => 'dress',
        ]);

        $catPants = Category::create([
            'nama_kategori' => 'Pants',
            'slug' => 'pants',
        ]);

        // Event aktif KamaKu (Contoh Papandayan Jazz)
        $eventAktif = Event::create([
            'nama_event' => 'The Papandayan Jazz Fest 2026',
            'deskripsi' => 'Kolaborasi official merchandise TPJazz X KamaKu dengan konsep effortless luxury dan sustainability.',
            'tanggal_mulai' => now()->subDays(1)->toDateString(),
            'tanggal_berakhir' => now()->addDays(14)->toDateString(),
            'lokasi_booth_ots' => 'Booth Official Merchandise KamaKu, The Papandayan Hotel Bandung',
        ]);

        // Produk 1: PO Event (status: open)
        $produkOpen = Product::create([
            'event_id' => $eventAktif->id,
            'nama_produk' => 'Kemeja Shibori TPJazz X KamaKu',
            'narasi' => 'Kemeja batik shibori berbahan katun serat alam dengan pewarnaan tangan artisanal edisi kolaborasi TPJazz 2026.',
            'isi_paket' => 'Kemeja Shibori TPJazz X KamaKu',
            'tagline' => 'Edisi Kolaborasi Terbatas',
            'estimasi_produksi' => '14-21 hari kerja',
            'tanggal_buka_po' => now()->subDay(),
            'tanggal_tutup_po' => now()->addDays(10),
            'maks_qty_per_order' => 3,
            'is_po_closed_manual' => false,
            'status_katalog' => 'aktif',
        ]);
        $produkOpen->categories()->attach([$catShirt->id]);

        ProductVariant::create([
            'product_id' => $produkOpen->id,
            'warna' => 'Indigo Alam',
            'ukuran' => 'L',
            'kuota_po' => 10,
            'kuota_terpakai' => 2,
            'harga_normal' => 385000,
            'harga_diskon' => 345000,
        ]);

        ProductVariant::create([
            'product_id' => $produkOpen->id,
            'warna' => 'Terracotta',
            'ukuran' => 'M',
            'kuota_po' => 5,
            'kuota_terpakai' => 5, // sengaja penuh untuk uji trigger batas kuota
            'harga_normal' => 385000,
            'harga_diskon' => null,
        ]);

        // Produk 2: PO General (status: coming_soon, kuota tanpa batas)
        $produkComingSoon = Product::create([
            'event_id' => null,
            'nama_produk' => 'Puffy Outer Shibori KamaKu',
            'narasi' => 'Outer katun potongan free size dengan detail motif batik shibori dan nuansa warna alam Nusantara.',
            'isi_paket' => 'Puffy Outer Shibori KamaKu',
            'tagline' => 'Effortless Luxury & Conscious Fashion',
            'estimasi_produksi' => '21 hari kerja',
            'tanggal_buka_po' => now()->addDays(3),
            'tanggal_tutup_po' => now()->addDays(17),
            'maks_qty_per_order' => 2,
            'is_po_closed_manual' => false,
            'status_katalog' => 'aktif',
        ]);
        $produkComingSoon->categories()->attach([$catOuter->id]);

        ProductVariant::create([
            'product_id' => $produkComingSoon->id,
            'warna' => 'Sage Alam',
            'ukuran' => 'Free Size',
            'kuota_po' => null, // tanpa batas (sisa_kuota = null)
            'kuota_terpakai' => 0,
            'harga_normal' => 425000,
            'harga_diskon' => null,
        ]);

        // Produk 3: PO Event ditutup (status: closed)
        $produkClosed = Product::create([
            'event_id' => $eventAktif->id,
            'nama_produk' => 'Riori Blouse Batik Shibori',
            'narasi' => 'Blouse katun dengan variasi batik shibori karya kolaborasi pengrajin lokal dan penyandang Down Syndrome.',
            'isi_paket' => 'Riori Blouse Batik Shibori',
            'tagline' => 'Batch PO Ditutup',
            'estimasi_produksi' => '14 hari kerja',
            'tanggal_buka_po' => now()->subDays(5),
            'tanggal_tutup_po' => now()->addDays(5),
            'maks_qty_per_order' => 2,
            'is_po_closed_manual' => true,
            'status_katalog' => 'aktif',
        ]);
        $produkClosed->categories()->attach([$catBlouse->id]);

        ProductVariant::create([
            'product_id' => $produkClosed->id,
            'warna' => 'Sogan Cokelat',
            'ukuran' => 'All Size',
            'kuota_po' => 15,
            'kuota_terpakai' => 15,
            'harga_normal' => 360000,
            'harga_diskon' => null,
        ]);
    }
}
