<?php

use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExpressPayPaymentController;
use App\Http\Controllers\Api\MaterialController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/payments/expresspay/postback', [ExpressPayPaymentController::class, 'postback']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', DashboardController::class);
    Route::get('/analytics', AnalyticsController::class)->middleware('role:admin,developer');
    Route::get('clients', [ClientController::class, 'index']);
    Route::post('clients', [ClientController::class, 'store']);
    Route::get('clients/{client}', [ClientController::class, 'show']);
    Route::match(['put', 'patch'], 'clients/{client}', [ClientController::class, 'update'])->middleware('role:admin,developer');
    Route::delete('clients/{client}', [ClientController::class, 'destroy'])->middleware('role:developer');
    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store']);
    Route::get('orders/{order}', [OrderController::class, 'show']);
    Route::match(['put', 'patch'], 'orders/{order}', [OrderController::class, 'update'])->middleware('role:developer');
    Route::delete('orders/{order}', [OrderController::class, 'destroy'])->middleware('role:developer');
    Route::post('orders/{order}/refunds', [OrderController::class, 'refund'])->middleware('role:developer');
    Route::post('orders/{order}/payments/expresspay', [ExpressPayPaymentController::class, 'initiate']);
    Route::post('orders/{order}/payments/expresspay/verify', [ExpressPayPaymentController::class, 'verify']);
    Route::get('orders/{order}/receipt.pdf', [ReceiptController::class, 'pdf']);
    Route::apiResource('materials', MaterialController::class)->only(['index', 'show']);
    Route::apiResource('products', ProductController::class)->only(['index', 'show']);
    Route::middleware('role:admin,developer')->group(function () {
        Route::apiResource('materials', MaterialController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('products', ProductController::class)->only(['store', 'update', 'destroy']);
    });
});
