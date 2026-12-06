<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;

class ReviewSummaryService
{
    public function forProduct(Product $product, ?User $user = null, int $perPage = 5): array
    {
        $stats = Review::visible()
            ->where('product_id', $product->id)
            ->selectRaw('
                COUNT(*) as total_reviews,
                COALESCE(AVG(rating), 0) as avg_rating,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as count_5,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as count_4,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as count_3,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as count_2,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as count_1
            ')
            ->first();

        $totalReviews = (int) ($stats->total_reviews ?? 0);
        $avgRating = $totalReviews > 0 ? round((float) $stats->avg_rating, 1) : 0.0;

        $breakdown = [];
        for ($star = 5; $star >= 1; $star--) {
            $count = (int) ($stats->{"count_{$star}"} ?? 0);
            $percentage = $totalReviews > 0 ? round(($count / $totalReviews) * 100, 1) : 0.0;

            $breakdown[$star] = [
                'count' => $count,
                'percentage' => $percentage,
            ];
        }

        $reviews = Review::visible()
            ->where('product_id', $product->id)
            ->with(['user', 'orderItem.order'])
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        $eligibleOrderItems = collect();
        $userReviews = collect();
        $isShopOwner = false;

        if ($user) {
            $isShopOwner = $product->shop && $product->shop->user_id === $user->id;

            $eligibleOrderItems = OrderItem::query()
                ->where('product_id', $product->id)
                ->whereHas('order', fn ($q) => $q
                    ->where('user_id', $user->id)
                    ->where('status', Order::STATUS_COMPLETED))
                ->whereDoesntHave('review')
                ->with('order')
                ->latest('id')
                ->get();

            $userReviews = Review::query()
                ->where('product_id', $product->id)
                ->where('user_id', $user->id)
                ->with('orderItem.order')
                ->latest()
                ->get();
        }

        return [
            'totalReviews' => $totalReviews,
            'avgRating' => $avgRating,
            'breakdown' => $breakdown,
            'reviews' => $reviews,
            'eligibleOrderItems' => $eligibleOrderItems,
            'userReviews' => $userReviews,
            'isShopOwner' => $isShopOwner,
        ];
    }
}
