<?php

use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

// === BLOK RUTE PUBLIK (Neysa) ===
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/products', [PublicController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [PublicController::class, 'show'])->name('products.show');

// Rute placeholder sementara (hapus setelah PR Auth Arian & Cart Tania di-merge)
Route::view('/login', 'welcome')->name('login');
Route::view('/register', 'welcome')->name('register');
Route::post('/logout', fn () => redirect()->route('home'))->name('logout');
Route::view('/pesanan-saya', 'welcome')->name('customer.orders.index');
Route::view('/keranjang', 'welcome')->name('customer.cart.index');