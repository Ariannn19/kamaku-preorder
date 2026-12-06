<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\EventController;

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

Route::get('/', function () {
    return view('welcome');
})->name('home');
