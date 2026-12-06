<?php

/**
 * MAIN route file. Only TV1 (team lead) edits this file.
 * Other members add routes only to their own files:
 *   routes/public.php (TV3), routes/shop.php (TV3, TV4, TV5), routes/seller.php (TV2), routes/admin.php (TV5)
 */

use Illuminate\Support\Facades\Route;

// ---------- Public pages: home, listing, detail, shop (TV3) ----------
require __DIR__ . '/public.php';

// ---------- Signed-in buyer area (TV3, TV4, TV5) ----------
// Sellers can also buy, so both roles are allowed.
Route::middleware(['auth', 'role:buyer,seller'])
    ->name('shop.')
    ->group(base_path('routes/shop.php'));

// ---------- Seller area (TV2) ----------
Route::middleware(['auth', 'role:seller'])
    ->prefix('seller')
    ->name('seller.')
    ->group(base_path('routes/seller.php'));

// ---------- Admin area (TV5) ----------
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(base_path('routes/admin.php'));

// ---------- Sign-in, registration, forgot password, profile (TV1) ----------
require __DIR__ . '/auth.php';
