<?php

use App\Http\Controllers\Seller\DashboardController;
use App\Http\Controllers\Seller\OrderController;
use App\Http\Controllers\Seller\ProductController;
use App\Http\Controllers\Seller\ShopController;
use Illuminate\Support\Facades\Route;

// Sellers WITHOUT a shop yet, or whose shop is not approved
Route::get('/shop/create', [ShopController::class, 'create'])->name('shop.create');
Route::post('/shop', [ShopController::class, 'store'])->name('shop.store');
Route::get('/shop/pending', [ShopController::class, 'pending'])->name('shop.pending');

// Only for sellers whose shop HAS BEEN APPROVED
Route::middleware('shop.approved')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/shop/edit', [ShopController::class, 'edit'])->name('shop.edit');
    Route::put('/shop', [ShopController::class, 'update'])->name('shop.update');

    Route::resource('products', ProductController::class);

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');

    // ===== TV5: Shop reviews (seller views & replies) =====
    Route::get('/reviews', [\App\Http\Controllers\Seller\ReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}/reply', [\App\Http\Controllers\Seller\ReviewController::class, 'reply'])->name('reviews.reply');
});
