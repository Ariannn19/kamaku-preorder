<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Api\PostalCodeController;
use App\Http\Controllers\Api\VariantApiController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\PublicController;
use App\Models\Order;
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

        // Keranjang Belanja (T-08b)
        Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
        Route::post('/keranjang', [CartController::class, 'store'])->name('cart.store');
        Route::patch('/keranjang/{variant}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/keranjang/{variant}', [CartController::class, 'destroy'])->name('cart.destroy');

        // Checkout & Simpan Alamat Baru
        Route::view('/checkout', 'customer.checkout.index')->name('checkout.index');

        // Buku Alamat Pengiriman (T-08a)
        Route::get('/alamat', [AddressController::class, 'index'])->name('addresses.index');
        Route::post('/alamat', [AddressController::class, 'store'])->name('addresses.store');
        Route::put('/alamat/{address}', [AddressController::class, 'update'])->name('addresses.update');
        Route::patch('/alamat/{address}/default', [AddressController::class, 'setDefault'])->name('addresses.set-default');
        Route::delete('/alamat/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
        // Checkout Transaksional FIFO (T-10a)
        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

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
                    } catch (Throwable $e) {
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
