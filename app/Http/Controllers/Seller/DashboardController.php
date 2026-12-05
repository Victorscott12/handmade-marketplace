<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $shop = Auth::user()->shop;

        $orderQuery = Order::whereHas('items.product', function ($q) use ($shop) {
            $q->where('shop_id', $shop->id);
        });

        $completedOrderIds = (clone $orderQuery)
            ->where('status', 'completed')
            ->pluck('id');

        $revenue = OrderItem::whereIn('order_id', $completedOrderIds)
            ->whereHas('product', function ($q) use ($shop) {
                $q->where('shop_id', $shop->id);
            })
            ->selectRaw('COALESCE(SUM(price * quantity), 0) as total')
            ->value('total');

        $bestSellingProducts = $shop->products()
            ->withSum(['orderItems as total_sold' => function ($query) use ($completedOrderIds) {
                $query->whereIn('order_id', $completedOrderIds);
            }], 'quantity')
            ->orderByDesc('total_sold')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        $stats = [
            'products'       => $shop->products()->count(),
            'pending_orders' => (clone $orderQuery)->where('status', 'pending')->count(),
            'completed'      => $completedOrderIds->count(),
            'revenue'        => $revenue,
        ];

        return view('seller.dashboard', compact('shop', 'stats', 'bestSellingProducts'));
    }
}