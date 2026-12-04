<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateReviewStatusRequest;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $status = (string) $request->input('status', '');
        $rating = $request->filled('rating') ? (int) $request->input('rating') : null;

        $reviews = Review::query()
            ->with([
                'product' => fn ($q) => $q->withTrashed()->with('shop'),
                'user',
                'orderItem.order',
            ])
            ->when($search !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('comment', 'like', "%{$search}%")
                ->orWhere('seller_reply', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($uq) => $uq
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))
                ->orWhereHas('product', fn ($pq) => $pq->withTrashed()->where('name', 'like', "%{$search}%"))))
            ->when(
                in_array($status, [Review::STATUS_VISIBLE, Review::STATUS_HIDDEN], true),
                fn ($query) => $query->where('status', $status)
            )
            ->when(
                $rating !== null && $rating >= 1 && $rating <= 5,
                fn ($query) => $query->where('rating', $rating)
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statusCounts = Review::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('admin.reviews.index', compact('reviews', 'search', 'status', 'rating', 'statusCounts'));
    }

    public function updateStatus(UpdateReviewStatusRequest $request, Review $review): RedirectResponse
    {
        $newStatus = $request->validated('status');

        DB::transaction(function () use ($review, $newStatus): void {
            $review->forceFill(['status' => $newStatus])->save();
            $review->refreshProductRating();
        });

        $message = $newStatus === Review::STATUS_HIDDEN
            ? 'Đã ẩn đánh giá vi phạm và cập nhật lại điểm đánh giá sản phẩm.'
            : 'Đã hiển thị lại đánh giá và cập nhật lại điểm đánh giá sản phẩm.';

        return back()->with('success', $message);
    }
}
