@extends('layouts.app')

@section('title', 'Handmade product approval')

@push('styles')
<style>.bg-brand { background-color: var(--brand) !important; }</style>
@endpush

@section('content')
@include('admin._nav', ['navPendingProducts' => $statusCounts[\App\Models\Product::STATUS_PENDING] ?? 0])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Handmade product moderation</h1>
        <p class="text-muted small mb-0">Approve new products so they appear in public storefronts, or reject them with a reason.</p>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach ([
        '' => ['All', array_sum($statusCounts)],
        \App\Models\Product::STATUS_PENDING => ['Pending', $statusCounts[\App\Models\Product::STATUS_PENDING] ?? 0],
        \App\Models\Product::STATUS_ACTIVE => ['On sale', $statusCounts[\App\Models\Product::STATUS_ACTIVE] ?? 0],
        \App\Models\Product::STATUS_REJECTED => ['Rejected', $statusCounts[\App\Models\Product::STATUS_REJECTED] ?? 0],
        \App\Models\Product::STATUS_HIDDEN => ['Hidden', $statusCounts[\App\Models\Product::STATUS_HIDDEN] ?? 0],
    ] as $key => [$label, $count])
        <a href="{{ route('admin.products.index', array_filter(['status' => $key, 'q' => $search, 'category_id' => $categoryId])) }}"
           class="btn btn-sm {{ $status === $key ? 'btn-brand' : 'btn-outline-secondary' }}">
            {{ $label }} <span class="badge text-bg-light ms-1">{{ $count }}</span>
        </a>
    @endforeach
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.products.index') }}" class="row g-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="col-md-6">
                <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Search by product name, description or shop name...">
            </div>
            <div class="col-md-4">
                <select name="category_id" class="form-select">
                    <option value="">All categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-brand w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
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
                    <th>Category</th>
                    <th>Shop / Artisan</th>
                    <th>Price &amp; Stock</th>
                    <th>Status</th>
                    <th class="text-end">Moderation</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td style="max-width: 320px;">
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded border" width="52" height="52" style="object-fit: cover;">
                                <div>
                                    <div class="fw-bold">{{ $product->name }}</div>
                                    <div class="small text-muted text-truncate" style="max-width: 240px;">{{ $product->description }}</div>
                                    @if ($product->reject_reason)
                                        <div class="small text-danger"><strong>Rejection reason:</strong> {{ $product->reject_reason }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge text-bg-light border">{{ $product->category?->name ?? '—' }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $product->shop?->name ?? '—' }}</div>
                            <div class="small text-muted">{{ $product->shop?->user?->name ?? '' }}</div>
                        </td>
                        <td>
                            <div class="fw-bold text-brand">{{ $product->price_formatted }}</div>
                            <div class="small text-muted">Stock: {{ $product->stock }}</div>
                        </td>
                        <td>
                            @php
                                $badge = match ($product->status) {
                                    \App\Models\Product::STATUS_ACTIVE => ['text-bg-success', 'On sale'],
                                    \App\Models\Product::STATUS_REJECTED => ['text-bg-danger', 'Rejected'],
                                    \App\Models\Product::STATUS_HIDDEN => ['text-bg-secondary', 'Hidden'],
                                    default => ['text-bg-warning', 'Pending'],
                                };
                            @endphp
                            <span class="badge {{ $badge[0] }}">{{ $badge[1] }}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($product->status !== \App\Models\Product::STATUS_ACTIVE)
                                <form method="POST" action="{{ route('admin.products.status', $product) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ \App\Models\Product::STATUS_ACTIVE }}">
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="bi bi-check-lg me-1"></i>Approve
                                    </button>
                                </form>
                            @endif

                            @if ($product->status !== \App\Models\Product::STATUS_REJECTED)
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        data-bs-toggle="modal" data-bs-target="#rejectProductModal{{ $product->id }}">
                                    <i class="bi bi-x-lg me-1"></i>Reject
                                </button>
                            @endif

                            @if ($product->status === \App\Models\Product::STATUS_ACTIVE)
                                <form method="POST" action="{{ route('admin.products.status', $product) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ \App\Models\Product::STATUS_HIDDEN }}">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-eye-slash me-1"></i>Hide
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">No matching products found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($products->hasPages())
        <div class="card-footer bg-white">{{ $products->links() }}</div>
    @endif
</div>

@foreach ($products as $product)
    @if ($product->status !== \App\Models\Product::STATUS_REJECTED)
        <div class="modal fade" id="rejectProductModal{{ $product->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('admin.products.status', $product) }}" class="modal-content">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ \App\Models\Product::STATUS_REJECTED }}">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Reject product: {{ $product->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label fw-semibold">Rejection reason <span class="text-danger">*</span></label>
                        <textarea name="reject_reason" class="form-control" rows="3" maxlength="255" required
                                  placeholder="Explain why the product does not meet the standards..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Confirm rejection</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach
@endsection
