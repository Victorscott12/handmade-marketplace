<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A seller must have a shop approved by an admin before accessing the seller management area. */
class EnsureShopApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $shop = $request->user()?->shop;

        if (! $shop) {
            return redirect()->route('seller.shop.create')
                ->with('warning', 'You need to create a shop first.');
        }

        if (! $shop->isApproved()) {
            return redirect()->route('seller.shop.pending')
                ->with('warning', 'Your shop is waiting for admin approval.');
        }

        return $next($request);
    }
}
