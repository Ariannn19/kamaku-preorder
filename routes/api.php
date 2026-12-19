<?php

use App\Http\Controllers\Api\V1\DashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\HomeController;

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
});