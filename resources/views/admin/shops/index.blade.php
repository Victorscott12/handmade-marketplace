@extends('layouts.app')

@section('title', 'Artisan shop approval')

@push('styles')
<style>.bg-brand { background-color: var(--brand) !important; }</style>
@endpush

@section('content')
@include('admin._nav', ['navPendingShops' => $statusCounts[\App\Models\Shop::STATUS_PENDING] ?? 0])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Artisan shop moderation</h1>
        <p class="text-muted small mb-0">Approve shop applications, give a reason when rejecting, or suspend shops that violate the rules.</p>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach ([
        '' => ['All', array_sum($statusCounts)],
        \App\Models\Shop::STATUS_PENDING => ['Pending', $statusCounts[\App\Models\Shop::STATUS_PENDING] ?? 0],
        \App\Models\Shop::STATUS_APPROVED => ['Approved', $statusCounts[\App\Models\Shop::STATUS_APPROVED] ?? 0],
        \App\Models\Shop::STATUS_REJECTED => ['Rejected', $statusCounts[\App\Models\Shop::STATUS_REJECTED] ?? 0],
        \App\Models\Shop::STATUS_SUSPENDED => ['Suspended', $statusCounts[\App\Models\Shop::STATUS_SUSPENDED] ?? 0],
    ] as $key => [$label, $count])
        <a href="{{ route('admin.shops.index', array_filter(['status' => $key, 'q' => $search])) }}"
           class="btn btn-sm {{ $status === $key ? 'btn-brand' : 'btn-outline-secondary' }}">
            {{ $label }} <span class="badge text-bg-light ms-1">{{ $count }}</span>
        </a>
    @endforeach
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.shops.index') }}" class="row g-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="col-md-10">
                <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Search by shop name, description, or owner name or email...">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-brand w-100"><i class="bi bi-search me-1"></i>Search</button>
                <a href="{{ route('admin.shops.index') }}" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Shop</th>
                    <th>Owner</th>
                    <th>Contact info &amp; Story</th>
                    <th>Products</th>
                    <th>Status</th>
                    <th class="text-end">Moderation</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($shops as $shop)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $shop->name }}</div>
                            <div class="small text-muted font-monospace">{{ $shop->slug }}</div>
                            <div class="small text-muted">Registered: {{ $shop->created_at?->format('d/m/Y') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $shop->user?->name ?? '—' }}</div>
                            <div class="small text-muted">{{ $shop->user?->email ?? '' }}</div>
                        </td>
                        <td style="max-width: 300px;">
                            <div class="small">{{ $shop->description ?: 'No description yet.' }}</div>
                            @if ($shop->phone || $shop->address)
                                <div class="small text-muted mt-1">
                                    {{ $shop->phone ? 'Phone: ' . $shop->phone : '' }}
                                    {{ $shop->address ? ' • ' . $shop->address : '' }}
                                </div>
                            @endif
                            @if ($shop->reject_reason)
                                <div class="small text-danger mt-1">
                                    <strong>Reason:</strong> {{ $shop->reject_reason }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge text-bg-light border">{{ $shop->products_count }}</span>
                        </td>
                        <td>
                            @php
                                $badge = match ($shop->status) {
                                    \App\Models\Shop::STATUS_APPROVED => ['text-bg-success', 'Approved'],
                                    \App\Models\Shop::STATUS_REJECTED => ['text-bg-danger', 'Rejected'],
                                    \App\Models\Shop::STATUS_SUSPENDED => ['text-bg-dark', 'Suspended'],
                                    default => ['text-bg-warning', 'Pending'],
                                };
                            @endphp
                            <span class="badge {{ $badge[0] }}">{{ $badge[1] }}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($shop->status !== \App\Models\Shop::STATUS_APPROVED)
                                <form method="POST" action="{{ route('admin.shops.status', $shop) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ \App\Models\Shop::STATUS_APPROVED }}">
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="bi bi-check-lg me-1"></i>Approve
                                    </button>
                                </form>
                            @endif

                            @if ($shop->status !== \App\Models\Shop::STATUS_REJECTED)
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        data-bs-toggle="modal" data-bs-target="#rejectShopModal{{ $shop->id }}">
                                    <i class="bi bi-x-lg me-1"></i>Reject
                                </button>
                            @endif

                            @if ($shop->status === \App\Models\Shop::STATUS_APPROVED)
                                <button type="button" class="btn btn-sm btn-outline-dark"
                                        data-bs-toggle="modal" data-bs-target="#suspendShopModal{{ $shop->id }}">
                                    <i class="bi bi-pause-circle me-1"></i>Suspend
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">No matching shops found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($shops->hasPages())
        <div class="card-footer bg-white">{{ $shops->links() }}</div>
    @endif
</div>

@foreach ($shops as $shop)
    @if ($shop->status !== \App\Models\Shop::STATUS_REJECTED)
        <div class="modal fade" id="rejectShopModal{{ $shop->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('admin.shops.status', $shop) }}" class="modal-content">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ \App\Models\Shop::STATUS_REJECTED }}">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Reject shop: {{ $shop->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label fw-semibold">Rejection reason <span class="text-danger">*</span></label>
                        <textarea name="reject_reason" class="form-control" rows="3" maxlength="255" required
                                  placeholder="Explain the reason so the artisan can update their profile..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Confirm rejection</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($shop->status === \App\Models\Shop::STATUS_APPROVED)
        <div class="modal fade" id="suspendShopModal{{ $shop->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('admin.shops.status', $shop) }}" class="modal-content">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ \App\Models\Shop::STATUS_SUSPENDED }}">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Suspend shop: {{ $shop->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label fw-semibold">Suspension reason (optional)</label>
                        <textarea name="reject_reason" class="form-control" rows="3" maxlength="255"
                                  placeholder="Note the reason for suspending this shop..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-dark">Confirm suspension</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach
@endsection
