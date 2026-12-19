<?php

use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    Route::get('/ping', fn () => response()->json([
        'status' => 'ok',
        'message' => 'KamaKu API nyambung!',
    ]));

    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/home', [HomeController::class, 'index']);
    Route::get('/products', [ProductController::class, 'index']);
});