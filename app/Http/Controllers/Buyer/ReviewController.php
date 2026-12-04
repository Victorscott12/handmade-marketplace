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
            abort(403, 'Bạn không thể tự đánh giá sản phẩm của cửa hàng mình.');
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
                abort(403, 'Chỉ người mua có đơn hàng đã hoàn thành cho sản phẩm này mới được đánh giá.');
            }

            if ($orderItem->review()->exists()) {
                return back()
                    ->withInput()
                    ->with('error', 'Bạn đã đánh giá sản phẩm này cho đơn hàng đã chọn rồi.');
            }
        } else {
            if (! (clone $completedItemsQuery)->exists()) {
                abort(403, 'Chỉ người mua có đơn hàng đã hoàn thành mới được đánh giá sản phẩm này.');
            }

            $orderItem = (clone $completedItemsQuery)->whereDoesntHave('review')->latest('id')->first();

            if (! $orderItem) {
                return back()
                    ->withInput()
                    ->with('error', 'Bạn đã đánh giá tất cả các lượt mua hoàn thành của sản phẩm này.');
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
                ->with('error', 'Đánh giá cho đơn hàng này đã được ghi nhận trước đó.');
        }

        return back()->with('success', 'Cảm ơn bạn đã gửi đánh giá sản phẩm!');
    }
}
