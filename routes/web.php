<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Api\PostalCodeController;
use App\Http\Controllers\Api\VariantApiController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\PublicController;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\UserAddress;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Webhook callback dari server Midtrans (tanpa auth)
Route::post('/midtrans/notification', [MidtransController::class, 'notification'])
    ->name('midtrans.notification');

// === BLOK RUTE PUBLIK ===
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/products', [PublicController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [PublicController::class, 'show'])->name('products.show');

// Auth untuk pengguna yang belum login
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

// Logout untuk semua pengguna yang sudah login
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Area Customer (keranjang, alamat, checkout, riwayat pesanan)
Route::middleware(['auth', 'role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function (): void {
        Route::get('/dashboard', fn () => redirect()->route('customer.orders.index'))->name('dashboard');

        // Keranjang
        Route::view('/keranjang', 'customer.checkout.cart')->name('cart.index');

        Route::post('/keranjang', function (Request $request) {
            $variantId = (int) $request->input('product_variant_id', $request->input('variant_id'));
            $qty = max(1, (int) $request->input('qty', 1));
            $variant = ProductVariant::with('product.event')->find($variantId);

            if ($variant && $variant->product) {
                $cart = session('cart', []);
                $hargaAktif = $variant->harga_diskon
                    ?? $variant->harga_normal
                    ?? $variant->product->harga_diskon
                    ?? $variant->product->harga_normal
                    ?? 0;

                if (isset($cart[$variant->id])) {
                    $cart[$variant->id]['qty'] += $qty;
                } else {
                    $cart[$variant->id] = [
                        'variant_id' => $variant->id,
                        'nama_produk' => $variant->product->nama_produk,
                        'warna' => $variant->warna ?? '-',
                        'ukuran' => $variant->ukuran ?? '-',
                        'harga_satuan' => (float) $hargaAktif,
                        'qty' => $qty,
                        'max_qty' => max(1, (int) ($variant->kuota ?? 99)),
                        'gambar' => $variant->product->gambar_utama ?? null,
                        'event_nama' => $variant->product->event?->nama_event,
                    ];
                }

                session(['cart' => $cart]);
            }

            return redirect()->route('customer.cart.index')
                ->with('success', 'Produk berhasil ditambahkan ke keranjang.');
        })->name('cart.store');

        Route::patch('/keranjang/{variant}', function (Request $request, int $variant) {
            $cart = session('cart', []);

            if (isset($cart[$variant])) {
                $maxQty = max(1, (int) ($cart[$variant]['max_qty'] ?? 99));
                $qty = max(1, min($maxQty, (int) $request->input('qty', 1)));
                $cart[$variant]['qty'] = $qty;
                session(['cart' => $cart]);
            }

            return redirect()->route('customer.cart.index')
                ->with('success', 'Jumlah produk di keranjang diperbarui.');
        })->name('cart.update');

        Route::delete('/keranjang/{variant}', function (int $variant) {
            $cart = session('cart', []);
            unset($cart[$variant]);
            session(['cart' => $cart]);

            return redirect()->route('customer.cart.index')
                ->with('success', 'Produk dihapus dari keranjang.');
        })->name('cart.destroy');

        // Checkout & Simpan Alamat Baru
        Route::view('/checkout', 'customer.checkout.index')->name('checkout.index');

        Route::post('/alamat', function (Request $request) {
            $validated = $request->validate([
                'label_alamat' => ['required', 'string', 'max:50'],
                'nama_penerima' => ['required', 'string', 'max:255'],
                'no_telepon' => ['required', 'string', 'max:20'],
                'provinsi' => ['required', 'string', 'max:255'],
                'kota_kabupaten' => ['required', 'string', 'max:255'],
                'kecamatan' => ['required', 'string', 'max:255'],
                'kelurahan_desa' => ['required', 'string', 'max:255'],
                'kode_pos' => ['required', 'string', 'max:10'],
                'alamat_rincian' => ['required', 'string'],
            ]);

            $isDefault = $request->boolean('is_default');
            if ($isDefault) {
                UserAddress::where('user_id', auth()->id())->update(['is_default' => false]);
            }

            UserAddress::create([
                ...$validated,
                'user_id' => auth()->id(),
                'is_default' => $isDefault || ! UserAddress::where('user_id', auth()->id())->exists(),
            ]);

            return redirect()->route('customer.checkout.index')
                ->with('success', 'Alamat pengiriman baru berhasil disimpan.');
        })->name('addresses.store');

        Route::post('/checkout', function (Request $request) {
            $cart = session('cart', []);
            if (empty($cart)) {
                return redirect()->route('customer.cart.index')
                    ->with('error', 'Keranjang belanja masih kosong.');
            }

            $metode = $request->input('metode_pemenuhan', 'ekspedisi');
            $address = null;

            if ($metode === 'ekspedisi') {
                $request->validate([
                    'user_address_id' => ['required', 'exists:user_addresses,id'],
                    'kurir' => ['required', 'string', 'max:50'],
                ]);
                $address = UserAddress::where('user_id', auth()->id())
                    ->findOrFail($request->input('user_address_id'));
            }

            $subtotal = collect($cart)->sum(fn ($i) => ((float) $i['harga_satuan']) * ((int) $i['qty']));
            $ongkir = $metode === 'ekspedisi' ? 15000 : 0;

            $order = Order::create([
                'kode_pesanan' => 'KMK-' . now()->format('YmdHis') . '-' . random_int(10, 99),
                'user_id' => auth()->id(),
                'metode_pemenuhan' => $metode,
                'snapshot_nama_penerima' => $address?->nama_penerima,
                'snapshot_no_telepon' => $address?->no_telepon,
                'snapshot_alamat_lengkap' => $address
                    ? "{$address->alamat_rincian}, Kel. {$address->kelurahan_desa}, Kec. {$address->kecamatan}, {$address->kota_kabupaten}, {$address->provinsi}"
                    : null,
                'snapshot_kode_pos' => $address?->kode_pos,
                'kurir' => $metode === 'ekspedisi' ? $request->input('kurir') : null,
                'subtotal' => $subtotal,
                'ongkos_kirim' => $ongkir,
                'total_bayar' => $subtotal + $ongkir,
                'payment_status' => 'pending',
                'payment_expired_at' => now()->addHour(),
                'order_status' => 'menunggu_pembayaran',
            ]);

            foreach ($cart as $variantId => $item) {
                $variant = ProductVariant::find($variantId);
                if (! $variant) {
                    continue;
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'snapshot_nama_produk' => $item['nama_produk'],
                    'snapshot_warna' => $item['warna'],
                    'snapshot_ukuran' => $item['ukuran'],
                    'harga_satuan' => $item['harga_satuan'],
                    'qty' => $item['qty'],
                    'subtotal_item' => ((float) $item['harga_satuan']) * ((int) $item['qty']),
                ]);
            }

            session()->forget('cart');

            try {
                if (config('midtrans.server_key')) {
                    app(MidtransService::class)->createSnapToken($order);
                }
            } catch (\Throwable $e) {
                report($e);

                return redirect()->route('customer.orders.index')
                    ->with('success', 'Pesanan dibuat, namun token pembayaran Midtrans gagal dibuat: ' . $e->getMessage());
            }

            return redirect()->route('customer.orders.index', ['pay' => $order->kode_pesanan])
                ->with('success', 'Pesanan berhasil dibuat! Silakan selesaikan pembayaran.');
        })->name('checkout.store');

        // Pesanan Saya + sinkronisasi status Midtrans saat redirect balik di localhost
        Route::get('/pesanan-saya', function (Request $request) {
            $pendingOrders = Order::where('user_id', auth()->id())
                ->where('payment_status', 'pending')
                ->whereNotNull('snap_token')
                ->latest()
                ->take(3)
                ->get();

            if ($pendingOrders->isNotEmpty() && config('midtrans.server_key')) {
                $midtrans = app(MidtransService::class);
                foreach ($pendingOrders as $pendingOrder) {
                    try {
                        $midtrans->syncTransactionStatus($pendingOrder);
                    } catch (\Throwable $e) {
                        // Abaikan jika transaksi belum dibuat di sisi Midtrans (404)
                    }
                }
            }

            $orders = Order::with('items')
                ->where('user_id', auth()->id())
                ->latest()
                ->get();

            return view('customer.checkout.orders', compact('orders'));
        })->name('orders.index');
    });

// Area Admin & Owner (kelola produk, event, verifikasi pesanan)
Route::middleware(['auth', 'role:admin,owner'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', function () {
            return redirect()->route('admin.events.index');
        })->name('dashboard');

        Route::resource('events', EventController::class)->except(['show']);
        Route::resource('categories', CategoryController::class)->except(['show', 'create', 'edit']);

        // Khusus Admin (Owner dilarang CRUD katalog & varian PO)
        Route::middleware('role:admin')->group(function () {
            Route::resource('products', ProductController::class);
            Route::patch('products/{product}/toggle-close', [ProductController::class, 'toggleCloseManual'])
                ->name('products.toggle-close');
            Route::patch('products/{product}/archive', [ProductController::class, 'archive'])
                ->name('products.archive');
            Route::post('products/{product}/duplicate', [ProductController::class, 'duplicate'])
                ->name('products.duplicate');
        });
    });

// Area Khusus Owner (kelola akun admin, laporan keuangan/omzet)
Route::middleware(['auth', 'role:owner'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {
        Route::get('/reports', function () {
            return 'Halaman Laporan Owner';
        })->name('reports');
    });

// API Publik (Detail Varian & Pencarian Kode Pos)
Route::get('/api/products/{product}/variants/{variant}', [VariantApiController::class, 'show'])
    ->name('api.products.variants.show');

Route::get('/api/postal-code', [PostalCodeController::class, 'lookup'])
    ->name('api.postal-code');