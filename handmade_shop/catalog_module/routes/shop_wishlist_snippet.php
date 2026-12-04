<?php

use App\Http\Controllers\Catalog\WishlistController;
use Illuminate\Support\Facades\Route;

// Append these two routes inside the existing Route::middleware('auth')->name('shop.') group in routes/shop.php:
Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
Route::post('/wishlist/{product}/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
