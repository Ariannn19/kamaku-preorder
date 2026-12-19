<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Api\PostalCodeController;
use App\Http\Controllers\Api\ShippingApiController;
use App\Http\Controllers\Api\VariantApiController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\ReportController as OwnerReportController;
use App\Http\Controllers\PublicController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Webhook callback dari server Midtrans (tanpa auth)
Route::post('/midtrans/notification', [MidtransController::class, 'notification'])
    ->name('midtrans.notification');

// === BLOK RUTE PUBLIK ===
Route::get('/', function () {
    $frontendUrl = rtrim((string) config('app.frontend_url'), '/');

    return $frontendUrl !== ''
        ? redirect()->away($frontendUrl)
        : app()->call([app(PublicController::class), 'home']);
})->name('home');

Route::get('/products', function (Request $request) {
    $frontendUrl = rtrim((string) config('app.frontend_url'), '/');

    if ($frontendUrl !== '') {
        $query = $request->getQueryString();
        return redirect()->away($frontendUrl . '/products' . ($query ? '?' . $query : ''));
    }

    return app()->call([app(PublicController::class), 'index']);
})->name('products.index');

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

// Endpoint JSON ringan untuk sinkronisasi status login ke header Next.js
Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::get('/session', function (Request $request) {
        $user = $request->user();
        $role = null;

        if ($user) {
            $rawRole = $user->role ?? 'customer';
            $role = $rawRole instanceof \BackedEnum ? $rawRole->value : (string) $rawRole;
        }

        return response()->json([
            'authenticated' => $user !== null,
            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->name ?? $user->email ?? 'Akun',
                'email' => $user->email ?? null,
                'role' => $role,
            ] : null,
            'csrf_token' => csrf_token(),
        ])->header('Cache-Control', 'no-store, private');
    })->name('session');

    Route::post('/logout', function (Request $request) {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'ok' => true,
            'csrf_token' => csrf_token(),
        ]);
    })->name('logout');
});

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
        // Riwayat & Pembatalan Pesanan (T-10b)
        Route::get('/pesanan-saya', [OrderController::class, 'index'])->name('orders.index');
        Route::patch('/pesanan-saya/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');
    });

// Area Admin & Owner (kelola produk, event, verifikasi pesanan)
Route::middleware(['auth', 'role:admin,owner'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::resource('events', EventController::class)->except(['show']);
        Route::resource('categories', CategoryController::class)->except(['show', 'create', 'edit']);

        // Khusus Admin (Owner dilarang CRUD katalog, varian PO, dan ubah status pesanan)
        Route::resource('products', ProductController::class)->except(['show']);
        Route::patch('products/{product}/quantities', [ProductController::class, 'updateProductQuantities'])
            ->name('products.quantities.update');
        Route::patch('products/{product}/archive', [ProductController::class, 'archive'])
            ->name('products.archive');

        // Kelola Operasional Pesanan & Laporan
        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
        Route::get('reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [AdminReportController::class, 'export'])->name('reports.export');
    });

// Area Khusus Owner (Dashboard & Laporan Read-Only)
Route::middleware(['auth', 'role:owner'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {
        Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/reports', [OwnerReportController::class, 'index'])->name('reports');
        Route::get('/reports/export', [OwnerReportController::class, 'export'])->name('reports.export');
        Route::get('/orders/{order}', [OwnerReportController::class, 'show'])->name('orders.show');
    });

// API Publik (Detail Varian & Pencarian Kode Pos)
Route::get('/api/products/{product}/variants/{variant}', [VariantApiController::class, 'show'])
    ->name('api.products.variants.show');

Route::get('/api/postal-code', [PostalCodeController::class, 'lookup'])
    ->name('api.postal-code');

// API RajaOngkir V2 Komerce (memakai session web + throttle kuota API)
Route::middleware(['auth', 'throttle:30,1'])
    ->prefix('api/shipping')
    ->name('api.shipping.')
    ->group(function (): void {
        Route::get('/destinations', [ShippingApiController::class, 'destinations'])
            ->name('destinations');
        Route::post('/cost', [ShippingApiController::class, 'cost'])
            ->name('cost');
    });