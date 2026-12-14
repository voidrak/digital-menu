<?php

use App\Http\Controllers\Api\AdminCategoryController;
use App\Http\Controllers\Api\AdminMenuItemController;
use App\Http\Controllers\Api\AdminOrderController;
use App\Http\Controllers\Api\AdminPaymentAccountController;
use App\Http\Controllers\Api\AdminSettingController;
use App\Http\Controllers\Api\AdminTableController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PublicMenuController;
use App\Http\Controllers\Api\PublicOrderController;
use Illuminate\Support\Facades\Route;

// Public customer endpoints
Route::get('/settings', [PublicMenuController::class, 'settings']);
Route::get('/menu', [PublicMenuController::class, 'menu']);
Route::get('/tables/resolve/{token}', [PublicMenuController::class, 'resolveTable']);
Route::post('/orders', [PublicOrderController::class, 'store']);
Route::get('/orders/{orderNumber}', [PublicOrderController::class, 'show']);

// Auth endpoints
Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('admin.auth')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::put('/auth/password', [AuthController::class, 'updatePassword']);

    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminOrderController::class, 'dashboard']);

        Route::get('/categories', [AdminCategoryController::class, 'index']);
        Route::post('/categories', [AdminCategoryController::class, 'store']);
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update']);
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy']);

        Route::get('/menu-items', [AdminMenuItemController::class, 'index']);
        Route::post('/menu-items', [AdminMenuItemController::class, 'store']);
        Route::put('/menu-items/{menuItem}', [AdminMenuItemController::class, 'update']);
        Route::post('/menu-items/{menuItem}', [AdminMenuItemController::class, 'update']);
        Route::delete('/menu-items/{menuItem}', [AdminMenuItemController::class, 'destroy']);

        Route::get('/tables', [AdminTableController::class, 'index']);
        Route::post('/tables', [AdminTableController::class, 'store']);
        Route::put('/tables/{table}', [AdminTableController::class, 'update']);
        Route::post('/tables/{table}/regenerate-qr', [AdminTableController::class, 'regenerateQr']);
        Route::delete('/tables/{table}', [AdminTableController::class, 'destroy']);

        Route::get('/orders', [AdminOrderController::class, 'index']);
        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus']);
        Route::patch('/orders/{order}/payment', [AdminOrderController::class, 'updatePayment']);
        Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy']);

        Route::get('/payment-accounts', [AdminPaymentAccountController::class, 'index']);
        Route::post('/payment-accounts', [AdminPaymentAccountController::class, 'store']);
        Route::put('/payment-accounts/{paymentAccount}', [AdminPaymentAccountController::class, 'update']);
        Route::delete('/payment-accounts/{paymentAccount}', [AdminPaymentAccountController::class, 'destroy']);

        Route::get('/cafe-settings', [AdminSettingController::class, 'show']);
        Route::put('/cafe-settings', [AdminSettingController::class, 'update']);
    });
});
