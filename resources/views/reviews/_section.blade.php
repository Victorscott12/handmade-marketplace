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
            <h2 class="h4 fw-bold mb-1">Đánh giá &amp; Nhận xét từ người mua</h2>
            <p class="text-muted small mb-0">Chỉ khách hàng có đơn hàng đã hoàn thành mới được phép gửi đánh giá.</p>
        </div>
        @if ($isShopOwner && Route::has('seller.reviews.index'))
            <a href="{{ route('seller.reviews.index') }}" class="btn btn-sm btn-outline-brand">
                <i class="bi bi-chat-dots me-1"></i>Quản lý đánh giá của shop
            </a>
        @endif
    </div>

    {{-- Tổng quan điểm sao & thanh tỷ lệ 5 -> 1 sao --}}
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
                    <div class="text-muted small">Dựa trên <strong>{{ $totalReviews }}</strong> đánh giá hiển thị</div>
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

    {{-- Form gửi đánh giá --}}
    <div id="review-form-section" class="card shadow-sm mb-4">
        <div class="card-body p-4">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-pencil-square text-brand me-2"></i>Viết đánh giá của bạn</h3>

            @guest
                <div class="alert alert-info mb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span>Vui lòng đăng nhập bằng tài khoản đã mua và hoàn thành đơn hàng để gửi đánh giá.</span>
                    <a href="{{ route('login') }}" class="btn btn-sm btn-brand">Đăng nhập</a>
                </div>
            @else
                @if ($isShopOwner)
                    <div class="alert alert-secondary mb-0">
                        Bạn là chủ cửa hàng của sản phẩm này nên không thể tự gửi đánh giá. Bạn có thể trả lời đánh giá của người mua ở danh sách bên dưới.
                    </div>
                @elseif (auth()->user()->isAdmin())
                    <div class="alert alert-secondary mb-0">
                        Tài khoản quản trị viên không tham gia đánh giá sản phẩm. Bạn có thể kiểm duyệt đánh giá tại trang quản trị.
                    </div>
                @elseif ($eligibleOrderItems->isNotEmpty())
                    <div class="alert alert-success py-2 px-3 small mb-3">
                        <i class="bi bi-patch-check-fill me-1"></i>
                        Xác nhận đã mua hàng: Bạn có <strong>{{ $eligibleOrderItems->count() }}</strong> lượt mua đã hoàn thành đủ điều kiện đánh giá.
                    </div>

                    <form method="POST" action="{{ route('shop.reviews.store', $product) }}">
                        @csrf

                        @if ($eligibleOrderItems->count() === 1)
                            <input type="hidden" name="order_item_id" value="{{ $eligibleOrderItems->first()->id }}">
                        @else
                            <div class="mb-3">
                                <label for="orderItemSelect" class="form-label fw-semibold">Chọn đơn hàng đã mua</label>
                                <select id="orderItemSelect" name="order_item_id" class="form-select @error('order_item_id') is-invalid @enderror">
                                    @foreach ($eligibleOrderItems as $item)
                                        <option value="{{ $item->id }}" @selected((string) old('order_item_id') === (string) $item->id)>
                                            Đơn {{ $item->order?->order_code ?? '#' . $item->order_id }} — SL: {{ $item->quantity }} ({{ $item->order?->created_at?->format('d/m/Y') }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('order_item_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endif

                        <div class="mb-3">
                            <label class="form-label fw-semibold d-block">Chọn số sao <span class="text-danger">*</span></label>
                            <input type="hidden" name="rating" id="selectedRatingInput" value="{{ old('rating', 5) }}">
                            <div class="d-flex align-items-center gap-3">
                                <div id="starSelector" class="fs-3 text-warning" style="cursor: pointer;" role="radiogroup" aria-label="Chọn số sao">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <i class="bi bi-star-fill star-choice" data-star="{{ $s }}"></i>
                                    @endfor
                                </div>
                                <span id="ratingDescriptor" class="small fw-semibold text-dark">5 sao (Tuyệt vời)</span>
                            </div>
                            @error('rating')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="reviewComment" class="form-label fw-semibold">Nội dung đánh giá <span class="text-danger">*</span></label>
                            <textarea id="reviewComment" name="comment" rows="3"
                                      class="form-control @error('comment') is-invalid @enderror"
                                      placeholder="Chia sẻ cảm nhận về chất liệu, độ hoàn thiện và đóng gói sản phẩm..."
                                      required>{{ old('comment') }}</textarea>
                            @error('comment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <button type="submit" class="btn btn-brand">
                            <i class="bi bi-send me-1"></i>Gửi đánh giá
                        </button>
                    </form>
                @elseif ($userReviews->isNotEmpty())
                    <div class="alert alert-success mb-0">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        Bạn đã hoàn tất đánh giá cho tất cả các lượt mua sản phẩm này.
                    </div>
                @else
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        Chỉ người mua có đơn hàng ở trạng thái <strong>Hoàn thành</strong> mới được gửi đánh giá cho sản phẩm này.
                    </div>
                @endif
            @endguest
        </div>
    </div>

    {{-- Danh sách đánh giá --}}
    <div class="d-flex flex-column gap-3">
        @forelse ($reviews as $review)
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ $review->user?->avatar_url }}" alt="{{ $review->user?->name ?? 'Khách' }}"
                                 class="rounded-circle border" width="40" height="40" style="object-fit: cover;">
                            <div>
                                <div class="fw-bold d-flex flex-wrap align-items-center gap-2">
                                    <span>{{ $review->user?->name ?? 'Người mua' }}</span>
                                    @if ($review->order_item_id)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="bi bi-patch-check-fill me-1"></i>Đã mua hàng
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
                                <strong class="text-brand"><i class="bi bi-shop me-1"></i>Phản hồi từ {{ $product->shop?->name ?? 'Người bán' }}</strong>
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
                                       placeholder="{{ $review->seller_reply ? 'Cập nhật phản hồi của shop...' : 'Trả lời đánh giá này...' }}"
                                       required>
                                <button type="submit" class="btn btn-outline-brand">
                                    {{ $review->seller_reply ? 'Cập nhật phản hồi' : 'Gửi phản hồi' }}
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
                    Chưa có đánh giá nào cho sản phẩm này.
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
        1: '1 sao (Không hài lòng)',
        2: '2 sao (Chưa đạt kỳ vọng)',
        3: '3 sao (Bình thường)',
        4: '4 sao (Hài lòng)',
        5: '5 sao (Tuyệt vời)'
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
