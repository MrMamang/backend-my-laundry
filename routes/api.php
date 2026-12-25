<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ServiceController;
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

    // CRUD Layanan Khusus Admin (Dilindungi Middleware Role Admin)
    Route::middleware('admin')->group(function () {
        Route::post('/services', [ServiceController::class, 'store']);
        Route::put('/services/{service}', [ServiceController::class, 'update']);
        Route::delete('/services/{service}', [ServiceController::class, 'destroy']);
    });
});
