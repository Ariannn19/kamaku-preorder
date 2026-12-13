<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\VariantApiController;
use App\Http\Controllers\Admin\ProductController;


// Webhook callback dari server Midtrans (tanpa auth)
Route::post('/midtrans/notification', [MidtransController::class, 'notification'])
    ->name('midtrans.notification');

// === BLOK RUTE PUBLIK ===
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/products', [PublicController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [PublicController::class, 'show'])->name('products.show');

Route::get('/', function () {
    return view('welcome');
})->name('home');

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

// Area Customer (checkout, alamat, riwayat pesanan)
Route::middleware(['auth', 'role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function (): void {
        Route::get('/dashboard', fn () => 'Dashboard Customer')->name('dashboard');
        // Rute placeholder sementara (hapus setelah PR Cart & Order Tania di-merge)
        Route::view('/pesanan-saya', 'welcome')->name('orders.index');
        Route::view('/keranjang', 'welcome')->name('cart.index');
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

Route::get('/api/products/{product}/variants/{variant}', [VariantApiController::class, 'show'])
->name('api.products.variants.show');