<?php

/**
 * BUYER area (signed in, role buyer).
 *  - TV3: wishlist, viewed artisan profiles...
 *  - TV4: cart, checkout, my orders
 *  - TV5: submitting reviews
 * Already wrapped by web.php: route name prefix 'shop.', middleware auth + role:buyer,seller.
 * (Sellers can also buy, so both roles are allowed.)
 * Controllers live in app/Http/Controllers/Buyer/
 *
 * Convention: each member groups their routes under a comment with their name to reduce Git conflicts.
 */

use App\Http\Controllers\Buyer\AddressController;
use App\Http\Controllers\Buyer\CartController;
use App\Http\Controllers\Buyer\CheckoutController;
use App\Http\Controllers\Buyer\MyOrderController;
use App\Http\Controllers\Buyer\PaymentController;
use Illuminate\Support\Facades\Route;

// ===== TV3: Wishlist =====
Route::get('/wishlist', [\App\Http\Controllers\Catalog\WishlistController::class, 'index'])->name('wishlist.index');
Route::post('/wishlist/{product}/toggle', [\App\Http\Controllers\Catalog\WishlistController::class, 'toggle'])->name('wishlist.toggle');

// ===== TV4: Cart, Checkout, Orders =====
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'add'])->name('cart.add');                 // body: product_id, quantity, buy_now
Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');
Route::patch('/cart/{item}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{item}', [CartController::class, 'destroy'])->name('cart.destroy');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'place'])->name('checkout.place');
Route::get('/checkout/success/{checkoutCode}', [CheckoutController::class, 'success'])->name('checkout.success');

Route::get('/payment/vnpay/return', [PaymentController::class, 'vnpayReturn'])->name('payment.vnpay.return');
Route::get('/payment/vnpay/mock', [PaymentController::class, 'mock'])->name('payment.vnpay.mock');
Route::get('/payment/vnpay/{checkoutCode}/start', [PaymentController::class, 'start'])->name('payment.vnpay.start');

Route::get('/my-orders', [MyOrderController::class, 'index'])->name('orders.index');
Route::get('/my-orders/{order:order_code}', [MyOrderController::class, 'show'])->name('orders.show');
Route::patch('/my-orders/{order:order_code}/cancel', [MyOrderController::class, 'cancel'])->name('orders.cancel');
Route::post('/my-orders/{order:order_code}/reorder', [MyOrderController::class, 'reorder'])->name('orders.reorder');

Route::resource('addresses', AddressController::class)->except(['show']);
Route::patch('/addresses/{address}/default', [AddressController::class, 'setDefault'])->name('addresses.default');

// ===== TV5: Reviews =====
Route::post('/products/{product}/reviews', [\App\Http\Controllers\Buyer\ReviewController::class, 'store'])->name('reviews.store');
