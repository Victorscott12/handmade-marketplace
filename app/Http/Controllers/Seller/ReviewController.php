<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\ReplyReviewRequest;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $shop = $request->user()->shop;
        $replyStatus = (string) $request->input('reply_status', '');
        $rating = $request->filled('rating') ? (int) $request->input('rating') : null;
        $search = trim((string) $request->input('q', ''));

        $reviews = Review::query()
            ->where('status', Review::STATUS_VISIBLE)
            ->whereHas('product', fn ($q) => $q->where('shop_id', $shop->id))
            ->with(['product.primaryImage', 'product.images', 'user', 'orderItem.order'])
            ->when($replyStatus === 'unreplied', fn ($q) => $q->whereNull('seller_reply'))
            ->when($replyStatus === 'replied', fn ($q) => $q->whereNotNull('seller_reply'))
            ->when(
                $rating !== null && $rating >= 1 && $rating <= 5,
                fn ($q) => $q->where('rating', $rating)
            )
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('comment', 'like', "%{$search}%")
                ->orWhere('seller_reply', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"))
                ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%"))))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('reviews.seller', compact('shop', 'reviews', 'replyStatus', 'rating', 'search'));
    }

    public function reply(ReplyReviewRequest $request, Review $review): RedirectResponse
    {
        $shop = $request->user()->shop;
        $review->loadMissing('product');

        abort_unless(
            $review->product && $review->product->shop_id === $shop->id,
            403,
            'Bạn chỉ có quyền trả lời đánh giá cho sản phẩm thuộc cửa hàng của mình.'
        );

        abort_if(
            $review->status !== Review::STATUS_VISIBLE,
            403,
            'Không thể trả lời đánh giá đang bị quản trị viên ẩn.'
        );

        $review->forceFill([
            'seller_reply' => $request->validated('seller_reply'),
            'replied_at' => now(),
        ])->save();

        return back()->with('success', 'Đã gửi phản hồi cho đánh giá của khách hàng.');
    }
}
