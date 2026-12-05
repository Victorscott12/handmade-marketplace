<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Buyer\StoreReviewRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Services\ReviewSummaryService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request, Product $product, ReviewSummaryService $summaryService): View
    {
        abort_unless(Product::public()->whereKey($product->id)->exists(), 404);

        $product->load(['category', 'shop.user', 'primaryImage', 'images']);
        $summary = $summaryService->forProduct($product, $request->user());

        return view('reviews.product', array_merge(['product' => $product], $summary));
    }

    public function store(StoreReviewRequest $request, Product $product): RedirectResponse
    {
        abort_unless(Product::public()->whereKey($product->id)->exists(), 404);

        $user = $request->user();
        $product->loadMissing('shop');

        if ($product->shop && $product->shop->user_id === $user->id) {
            abort(403, 'You cannot review products from your own shop.');
        }

        $completedItemsQuery = OrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q
                ->where('user_id', $user->id)
                ->where('status', Order::STATUS_COMPLETED));

        $requestedOrderItemId = $request->validated('order_item_id');

        if ($requestedOrderItemId !== null) {
            $orderItem = (clone $completedItemsQuery)->whereKey((int) $requestedOrderItemId)->first();

            if (! $orderItem) {
                abort(403, 'Only buyers with a completed order for this product can leave a review.');
            }

            if ($orderItem->review()->exists()) {
                return back()
                    ->withInput()
                    ->with('error', 'You have already reviewed this product for the selected order.');
            }
        } else {
            if (! (clone $completedItemsQuery)->exists()) {
                abort(403, 'Only buyers with a completed order can review this product.');
            }

            $orderItem = (clone $completedItemsQuery)->whereDoesntHave('review')->latest('id')->first();

            if (! $orderItem) {
                return back()
                    ->withInput()
                    ->with('error', 'You have already reviewed all of your completed purchases of this product.');
            }
        }

        try {
            DB::transaction(function () use ($product, $user, $orderItem, $request): void {
                $review = Review::create([
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'order_item_id' => $orderItem->id,
                    'rating' => (int) $request->validated('rating'),
                    'comment' => $request->validated('comment'),
                ]);

                $review->refreshProductRating();
            });
        } catch (UniqueConstraintViolationException|QueryException $e) {
            return back()
                ->withInput()
                ->with('error', 'A review for this order has already been recorded.');
        }

        return back()->with('success', 'Thank you for reviewing this product!');
    }
}
