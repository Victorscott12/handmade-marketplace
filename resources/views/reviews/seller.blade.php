@extends('layouts.app')

@section('title', 'Đánh giá sản phẩm của shop')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Quản lý đánh giá &amp; Phản hồi khách hàng</h1>
        <p class="text-muted small mb-0">Cửa hàng: <strong>{{ $shop->name }}</strong></p>
    </div>
    <a href="{{ route('seller.dashboard') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Kênh người bán
    </a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('seller.reviews.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Tìm theo tên sản phẩm, khách hàng hoặc nội dung...">
            </div>
            <div class="col-md-3">
                <select name="reply_status" class="form-select">
                    <option value="">Tất cả trạng thái phản hồi</option>
                    <option value="unreplied" @selected($replyStatus === 'unreplied')>Chưa phản hồi</option>
                    <option value="replied" @selected($replyStatus === 'replied')>Đã phản hồi</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="rating" class="form-select">
                    <option value="">Tất cả sao</option>
                    @for ($star = 5; $star >= 1; $star--)
                        <option value="{{ $star }}" @selected($rating === $star)>{{ $star }} sao</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-brand w-100"><i class="bi bi-funnel me-1"></i>Lọc</button>
                <a href="{{ route('seller.reviews.index') }}" class="btn btn-outline-secondary" title="Xóa bộ lọc"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="d-flex flex-column gap-3">
    @forelse ($reviews as $review)
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div class="d-flex align-items-center gap-3">
                        <img src="{{ $review->product?->image_url ?? asset('images/no-image.svg') }}"
                             alt="{{ $review->product?->name ?? 'Sản phẩm' }}"
                             class="rounded border" width="52" height="52" style="object-fit: cover;">
                        <div>
                            <div class="fw-bold">{{ $review->product?->name ?? 'Sản phẩm' }}</div>
                            <div class="small text-muted">
                                Khách hàng: <strong>{{ $review->user?->name ?? 'Ẩn danh' }}</strong>
                                &bull; {{ $review->created_at?->format('d/m/Y H:i') }}
                            </div>
                        </div>
                    </div>
                    <div class="text-warning">
                        @for ($i = 1; $i <= 5; $i++)
                            <i class="bi bi-star{{ $i <= $review->rating ? '-fill' : '' }}"></i>
                        @endfor
                    </div>
                </div>

                <p class="mb-3 text-break" style="white-space: pre-line;">{{ $review->comment }}</p>

                @if ($review->seller_reply)
                    <div class="p-3 rounded bg-brand-soft border mb-3">
                        <div class="small fw-bold text-brand mb-1">
                            Phản hồi của bạn ({{ $review->replied_at?->format('d/m/Y H:i') }})
                        </div>
                        <p class="small mb-0 text-break" style="white-space: pre-line;">{{ $review->seller_reply }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('seller.reviews.reply', $review) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="review_id" value="{{ $review->id }}">
                    <div class="input-group">
                        <textarea name="seller_reply" rows="2" class="form-control"
                                  placeholder="Nhập lời cảm ơn hoặc phản hồi tới khách hàng..." required>{{ (string) old('review_id') === (string) $review->id ? old('seller_reply') : $review->seller_reply }}</textarea>
                        <button type="submit" class="btn btn-brand">
                            <i class="bi bi-reply me-1"></i>{{ $review->seller_reply ? 'Cập nhật phản hồi' : 'Gửi phản hồi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @empty
        <div class="card shadow-sm">
            <div class="card-body text-center text-muted py-5">
                Cửa hàng chưa có đánh giá nào phù hợp.
            </div>
        </div>
    @endforelse
</div>

@if ($reviews->hasPages())
    <div class="mt-4">{{ $reviews->links() }}</div>
@endif
@endsection
