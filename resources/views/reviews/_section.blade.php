@php
    if (! isset($reviews, $totalReviews, $avgRating, $breakdown, $eligibleOrderItems, $userReviews, $isShopOwner)) {
        $summary = app(\App\Services\ReviewSummaryService::class)->forProduct($product, auth()->user());
        $totalReviews = $summary['totalReviews'];
        $avgRating = $summary['avgRating'];
        $breakdown = $summary['breakdown'];
        $reviews = $summary['reviews'];
        $eligibleOrderItems = $summary['eligibleOrderItems'];
        $userReviews = $summary['userReviews'];
        $isShopOwner = $summary['isShopOwner'];
    }
@endphp

<section id="reviews" class="mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h4 fw-bold mb-1">Buyer ratings &amp; reviews</h2>
            <p class="text-muted small mb-0">Only customers with a completed order can submit a review.</p>
        </div>
        @if ($isShopOwner && Route::has('seller.reviews.index'))
            <a href="{{ route('seller.reviews.index') }}" class="btn btn-sm btn-outline-brand">
                <i class="bi bi-chat-dots me-1"></i>Manage shop reviews
            </a>
        @endif
    </div>

    {{-- Star rating summary & 5 -> 1 star breakdown bars --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="row align-items-center g-4">
                <div class="col-md-4 text-center border-md-end">
                    <div class="display-4 fw-bold text-dark mb-1">{{ number_format($avgRating, 1) }}</div>
                    <div class="text-warning fs-5 mb-1">
                        @for ($i = 1; $i <= 5; $i++)
                            <i class="bi bi-star{{ $i <= round($avgRating) ? '-fill' : '' }}"></i>
                        @endfor
                    </div>
                    <div class="text-muted small">Based on <strong>{{ $totalReviews }}</strong> visible review(s)</div>
                </div>
                <div class="col-md-8">
                    @foreach ($breakdown as $star => $bar)
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="small fw-semibold text-nowrap" style="width: 56px;">
                                {{ $star }} <i class="bi bi-star-fill text-warning"></i>
                            </span>
                            <div class="progress flex-grow-1" style="height: 10px;">
                                <div class="progress-bar bg-warning" role="progressbar"
                                     style="width: {{ $bar['percentage'] }}%;"
                                     aria-valuenow="{{ $bar['percentage'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <span class="small text-muted font-monospace text-end" style="width: 90px;">
                                {{ $bar['count'] }} ({{ $bar['percentage'] }}%)
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Review submission form --}}
    <div id="review-form-section" class="card shadow-sm mb-4">
        <div class="card-body p-4">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-pencil-square text-brand me-2"></i>Write your review</h3>

            @guest
                <div class="alert alert-info mb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span>Please log in with an account that has a completed order for this product to submit a review.</span>
                    <a href="{{ route('login') }}" class="btn btn-sm btn-brand">Log in</a>
                </div>
            @else
                @if ($isShopOwner)
                    <div class="alert alert-secondary mb-0">
                        You own the shop that sells this product, so you cannot review it. You can reply to buyer reviews in the list below.
                    </div>
                @elseif (auth()->user()->isAdmin())
                    <div class="alert alert-secondary mb-0">
                        Administrator accounts cannot review products. You can moderate reviews from the admin panel.
                    </div>
                @elseif ($eligibleOrderItems->isNotEmpty())
                    <div class="alert alert-success py-2 px-3 small mb-3">
                        <i class="bi bi-patch-check-fill me-1"></i>
                        Verified purchase: you have <strong>{{ $eligibleOrderItems->count() }}</strong> completed purchase(s) eligible for review.
                    </div>

                    <form method="POST" action="{{ route('shop.reviews.store', $product) }}">
                        @csrf

                        @if ($eligibleOrderItems->count() === 1)
                            <input type="hidden" name="order_item_id" value="{{ $eligibleOrderItems->first()->id }}">
                        @else
                            <div class="mb-3">
                                <label for="orderItemSelect" class="form-label fw-semibold">Select a purchased order</label>
                                <select id="orderItemSelect" name="order_item_id" class="form-select @error('order_item_id') is-invalid @enderror">
                                    @foreach ($eligibleOrderItems as $item)
                                        <option value="{{ $item->id }}" @selected((string) old('order_item_id') === (string) $item->id)>
                                            Order {{ $item->order?->order_code ?? '#' . $item->order_id }} — Qty: {{ $item->quantity }} ({{ $item->order?->created_at?->format('d/m/Y') }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('order_item_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endif

                        <div class="mb-3">
                            <label class="form-label fw-semibold d-block">Select a rating <span class="text-danger">*</span></label>
                            <input type="hidden" name="rating" id="selectedRatingInput" value="{{ old('rating', 5) }}">
                            <div class="d-flex align-items-center gap-3">
                                <div id="starSelector" class="fs-3 text-warning" style="cursor: pointer;" role="radiogroup" aria-label="Select a rating">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <i class="bi bi-star-fill star-choice" data-star="{{ $s }}"></i>
                                    @endfor
                                </div>
                                <span id="ratingDescriptor" class="small fw-semibold text-dark">5 stars (Excellent)</span>
                            </div>
                            @error('rating')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="reviewComment" class="form-label fw-semibold">Your review <span class="text-danger">*</span></label>
                            <textarea id="reviewComment" name="comment" rows="3"
                                      class="form-control @error('comment') is-invalid @enderror"
                                      placeholder="Share your thoughts on the materials, finish and packaging..."
                                      required>{{ old('comment') }}</textarea>
                            @error('comment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <button type="submit" class="btn btn-brand">
                            <i class="bi bi-send me-1"></i>Submit review
                        </button>
                    </form>
                @elseif ($userReviews->isNotEmpty())
                    <div class="alert alert-success mb-0">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        You have already reviewed all of your purchases of this product.
                    </div>
                @else
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        Only buyers with an order in <strong>Completed</strong> status can review this product.
                    </div>
                @endif
            @endguest
        </div>
    </div>

    {{-- Review list --}}
    <div class="d-flex flex-column gap-3">
        @forelse ($reviews as $review)
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ $review->user?->avatar_url }}" alt="{{ $review->user?->name ?? 'Guest' }}"
                                 class="rounded-circle border" width="40" height="40" style="object-fit: cover;">
                            <div>
                                <div class="fw-bold d-flex flex-wrap align-items-center gap-2">
                                    <span>{{ $review->user?->name ?? 'Buyer' }}</span>
                                    @if ($review->order_item_id)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="bi bi-patch-check-fill me-1"></i>Verified purchase
                                        </span>
                                    @endif
                                </div>
                                <div class="text-warning small">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <i class="bi bi-star{{ $i <= $review->rating ? '-fill' : '' }}"></i>
                                    @endfor
                                </div>
                            </div>
                        </div>
                        <span class="small text-muted">{{ $review->created_at?->format('d/m/Y H:i') }}</span>
                    </div>

                    <p class="mb-0 text-break" style="white-space: pre-line;">{{ $review->comment }}</p>

                    @if ($review->seller_reply)
                        <div class="mt-3 p-3 rounded bg-brand-soft border">
                            <div class="d-flex justify-content-between align-items-center small mb-1">
                                <strong class="text-brand"><i class="bi bi-shop me-1"></i>Reply from {{ $product->shop?->name ?? 'Seller' }}</strong>
                                <span class="text-muted">{{ $review->replied_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            <p class="small mb-0 text-break" style="white-space: pre-line;">{{ $review->seller_reply }}</p>
                        </div>
                    @endif

                    @if ($isShopOwner && Route::has('seller.reviews.reply'))
                        <form method="POST" action="{{ route('seller.reviews.reply', $review) }}" class="mt-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="review_id" value="{{ $review->id }}">
                            <div class="input-group input-group-sm">
                                <input type="text" name="seller_reply" class="form-control"
                                       value="{{ (string) old('review_id') === (string) $review->id ? old('seller_reply') : $review->seller_reply }}"
                                       placeholder="{{ $review->seller_reply ? 'Update the shop reply...' : 'Reply to this review...' }}"
                                       required>
                                <button type="submit" class="btn btn-outline-brand">
                                    {{ $review->seller_reply ? 'Update reply' : 'Send reply' }}
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="card shadow-sm">
                <div class="card-body text-center text-muted py-5">
                    <i class="bi bi-chat-square-text fs-1 d-block mb-2"></i>
                    There are no reviews for this product yet.
                </div>
            </div>
        @endforelse
    </div>

    @if ($reviews->hasPages())
        <div class="mt-4 d-flex justify-content-center">{{ $reviews->links() }}</div>
    @endif
</section>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selector = document.getElementById('starSelector');
    const input = document.getElementById('selectedRatingInput');
    const descriptor = document.getElementById('ratingDescriptor');
    if (!selector || !input) return;

    const labels = {
        1: '1 star (Dissatisfied)',
        2: '2 stars (Below expectations)',
        3: '3 stars (Average)',
        4: '4 stars (Satisfied)',
        5: '5 stars (Excellent)'
    };

    const stars = selector.querySelectorAll('.star-choice');

    function renderStars(value) {
        stars.forEach(function (star) {
            const sVal = parseInt(star.getAttribute('data-star'), 10);
            if (sVal <= value) {
                star.classList.remove('bi-star', 'text-secondary');
                star.classList.add('bi-star-fill', 'text-warning');
            } else {
                star.classList.remove('bi-star-fill', 'text-warning');
                star.classList.add('bi-star', 'text-secondary');
            }
        });
        if (descriptor && labels[value]) {
            descriptor.textContent = labels[value];
        }
    }

    stars.forEach(function (star) {
        star.addEventListener('click', function () {
            const val = parseInt(this.getAttribute('data-star'), 10);
            input.value = val;
            renderStars(val);
        });
        star.addEventListener('mouseenter', function () {
            renderStars(parseInt(this.getAttribute('data-star'), 10));
        });
    });

    selector.addEventListener('mouseleave', function () {
        renderStars(parseInt(input.value || '5', 10));
    });

    renderStars(parseInt(input.value || '5', 10));
});
</script>
@endpush
