@extends('layouts.app')

@section('title', 'Manage product reviews')

@push('styles')
<style>.bg-brand { background-color: var(--brand) !important; }</style>
@endpush

@section('content')
@include('admin._nav')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Review moderation</h1>
        <p class="text-muted small mb-0">Hide spam or inappropriate reviews; the product average star rating is recalculated automatically.</p>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach ([
        '' => ['All', array_sum($statusCounts)],
        \App\Models\Review::STATUS_VISIBLE => ['Visible', $statusCounts[\App\Models\Review::STATUS_VISIBLE] ?? 0],
        \App\Models\Review::STATUS_HIDDEN => ['Hidden (violations)', $statusCounts[\App\Models\Review::STATUS_HIDDEN] ?? 0],
    ] as $key => [$label, $count])
        <a href="{{ route('admin.reviews.index', array_filter(['status' => $key, 'q' => $search, 'rating' => $rating])) }}"
           class="btn btn-sm {{ $status === $key ? 'btn-brand' : 'btn-outline-secondary' }}">
            {{ $label }} <span class="badge text-bg-light ms-1">{{ $count }}</span>
        </a>
    @endforeach
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.reviews.index') }}" class="row g-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="col-md-7">
                <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Search by review content, buyer or product name...">
            </div>
            <div class="col-md-3">
                <select name="rating" class="form-select">
                    <option value="">All ratings</option>
                    @for ($star = 5; $star >= 1; $star--)
                        <option value="{{ $star }}" @selected($rating === $star)>{{ $star }} star(s)</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-brand w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="{{ route('admin.reviews.index') }}" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Product</th>
                    <th>Reviewer</th>
                    <th>Rating &amp; Content</th>
                    <th>Status</th>
                    <th class="text-end">Moderation</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reviews as $review)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $review->product?->name ?? 'Deleted product' }}</div>
                            <div class="small text-muted">Shop: {{ $review->product?->shop?->name ?? '—' }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $review->user?->name ?? '—' }}</div>
                            <div class="small text-muted">{{ $review->user?->email ?? '' }}</div>
                            <div class="small text-muted">{{ $review->created_at?->format('d/m/Y H:i') }}</div>
                        </td>
                        <td style="max-width: 380px;">
                            <div class="text-warning small mb-1">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="bi bi-star{{ $i <= $review->rating ? '-fill' : '' }}"></i>
                                @endfor
                                <span class="text-muted ms-1">({{ $review->rating }}/5)</span>
                            </div>
                            <p class="small mb-1 text-break">{{ $review->comment }}</p>
                            @if ($review->seller_reply)
                                <div class="small bg-light border rounded p-2 text-muted">
                                    <strong>Seller reply:</strong> {{ $review->seller_reply }}
                                </div>
                            @endif
                        </td>
                        <td>
                            @if ($review->status === \App\Models\Review::STATUS_HIDDEN)
                                <span class="badge text-bg-danger">Hidden</span>
                            @else
                                <span class="badge text-bg-success">Visible</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <form method="POST" action="{{ route('admin.reviews.status', $review) }}" class="d-inline">
                                @csrf
                                @method('PATCH')
                                @if ($review->status === \App\Models\Review::STATUS_VISIBLE)
                                    <input type="hidden" name="status" value="{{ \App\Models\Review::STATUS_HIDDEN }}">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-eye-slash me-1"></i>Hide review
                                    </button>
                                @else
                                    <input type="hidden" name="status" value="{{ \App\Models\Review::STATUS_VISIBLE }}">
                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-eye me-1"></i>Restore
                                    </button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">No matching reviews found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($reviews->hasPages())
        <div class="card-footer bg-white">{{ $reviews->links() }}</div>
    @endif
</div>
@endsection
