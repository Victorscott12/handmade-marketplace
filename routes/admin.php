<?php

/**
 * TV5 (Admin) works in this file.
 * Already wrapped by web.php: prefix '/admin', route name prefix 'admin.', middleware auth + role:admin.
 * Controllers live in app/Http/Controllers/Admin/
 */

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\ShopController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

Route::resource('users', UserController::class)->only(['index', 'show', 'update']);
Route::resource('categories', CategoryController::class)->except(['show']);

Route::get('/shops', [ShopController::class, 'index'])->name('shops.index');
Route::patch('/shops/{shop}/status', [ShopController::class, 'updateStatus'])->name('shops.status');

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::patch('/products/{product}/status', [ProductController::class, 'updateStatus'])->name('products.status');

Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
Route::patch('/reviews/{review}/status', [ReviewController::class, 'updateStatus'])->name('reviews.status');
