<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

Route::get('products/{id}/image', [ProductController::class, 'image']);
Route::apiResource('products', ProductController::class)->only(['index', 'show']);

Route::middleware(['auth:sanctum'])->group(function (): void {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::middleware('role:admin')->group(function (): void {
        Route::apiResource('products', ProductController::class)->except(['index', 'show']);
        Route::patch('orders/{order}', [OrderController::class, 'update']);
    });

    Route::middleware('role:admin,pembeli')->get('orders', [OrderController::class, 'index']);
    Route::middleware('role:pembeli')->post('orders', [OrderController::class, 'store']);
});
