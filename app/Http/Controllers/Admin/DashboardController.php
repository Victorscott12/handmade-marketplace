<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Shop;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'users' => User::count(),
            'blocked_users' => User::where('status', User::STATUS_BLOCKED)->count(),
            'sellers' => User::where('role', User::ROLE_SELLER)->count(),
            'approved_shops' => Shop::where('status', Shop::STATUS_APPROVED)->count(),
            'pending_shops' => Shop::where('status', Shop::STATUS_PENDING)->count(),
            'active_products' => Product::where('status', Product::STATUS_ACTIVE)->count(),
            'pending_products' => Product::where('status', Product::STATUS_PENDING)->count(),
            'hidden_reviews' => Review::where('status', Review::STATUS_HIDDEN)->count(),
            'orders' => Order::count(),
            'revenue' => (int) Order::where('status', Order::STATUS_COMPLETED)->sum('total'),
        ];

        $recentOrders = Order::with(['buyer', 'shop'])
            ->latest()
            ->take(6)
            ->get();

        $categoriesBreakdown = Category::withCount('products')
            ->orderByDesc('products_count')
            ->orderBy('name')
            ->get();

        $categoryLabels = $categoriesBreakdown->pluck('name')->values()->all();
        $categoryCounts = $categoriesBreakdown->pluck('products_count')->map(fn ($c) => (int) $c)->values()->all();

        // Aggregate monthly revenue on a Collection to stay compatible with both MySQL and SQLite (tests)
        $monthlyRevenue = Order::where('status', Order::STATUS_COMPLETED)
            ->select('total', 'created_at')
            ->orderBy('created_at')
            ->get()
            ->groupBy(fn (Order $order) => $order->created_at?->format('Y-m') ?? now()->format('Y-m'))
            ->map(fn ($group) => [
                'label' => $group->first()->created_at?->format('m/Y') ?? now()->format('m/Y'),
                'total' => (int) $group->sum('total'),
            ]);

        $revenueLabels = $monthlyRevenue->pluck('label')->values()->all();
        $revenueValues = $monthlyRevenue->pluck('total')->values()->all();

        return view('admin.dashboard', compact(
            'stats',
            'recentOrders',
            'categoryLabels',
            'categoryCounts',
            'revenueLabels',
            'revenueValues'
        ));
    }
}
