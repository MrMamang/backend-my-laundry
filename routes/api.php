<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

// Public Auth Routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Protected Routes (Wajib Bearer Token Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::put('/auth/push-token', [AuthController::class, 'updatePushToken']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Layanan (dapat dilihat oleh Customer & Admin)
    Route::get('/services', [ServiceController::class, 'index']);

    // Pesanan (Customer: milik sendiri, Admin: semua pesanan)
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);

    // CRUD Layanan Khusus Admin (Dilindungi Middleware Role Admin)
    Route::middleware('admin')->group(function () {
        Route::post('/services', [ServiceController::class, 'store']);
        Route::put('/services/{service}', [ServiceController::class, 'update']);
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
        Route::delete('/services/{service}', [ServiceController::class, 'destroy']);
    });
});
