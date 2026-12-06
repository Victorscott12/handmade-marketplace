@extends('layouts.app')

@section('title', 'System administration')

@push('styles')
<style>
    .bg-brand { background-color: var(--brand) !important; }
</style>
@endpush

@section('content')
@include('admin._nav', [
    'navPendingShops' => $stats['pending_shops'],
    'navPendingProducts' => $stats['pending_products'],
])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">System overview</h1>
        <p class="text-muted small mb-0">Track revenue, orders, shops and the moderation queue.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-clockwise me-1"></i> Refresh
    </a>
</div>

@php($totalPending = $stats['pending_shops'] + $stats['pending_products'])
@if ($totalPending > 0)
    <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 shadow-sm mb-4" role="alert">
        <div>
            <i class="bi bi-bell-fill me-2"></i>
            <strong>{{ $stats['pending_shops'] }}</strong> shop(s) and <strong>{{ $stats['pending_products'] }}</strong> product(s) are awaiting admin approval.
        </div>
        <div class="d-flex gap-2">
            @if ($stats['pending_shops'] > 0)
                <a href="{{ route('admin.shops.index', ['status' => \App\Models\Shop::STATUS_PENDING]) }}" class="btn btn-sm btn-dark">Review shops</a>
            @endif
            @if ($stats['pending_products'] > 0)
                <a href="{{ route('admin.products.index', ['status' => \App\Models\Product::STATUS_PENDING]) }}" class="btn btn-sm btn-outline-dark">Review products</a>
            @endif
        </div>
    </div>
@endif

<div class="row g-3 mb-4">
    @foreach ([
        ['bi-cash-coin', 'Revenue (completed orders)', number_format($stats['revenue'], 0, ',', '.') . ' VND', null, 'text-success'],
        ['bi-receipt', 'Total orders', number_format($stats['orders']), null, 'text-primary'],
        ['bi-hourglass-split', 'Shops pending approval', number_format($stats['pending_shops']), route('admin.shops.index', ['status' => \App\Models\Shop::STATUS_PENDING]), 'text-warning'],
        ['bi-box-seam', 'Products pending approval', number_format($stats['pending_products']), route('admin.products.index', ['status' => \App\Models\Product::STATUS_PENDING]), 'text-warning'],
        ['bi-people', 'Total users', number_format($stats['users']), route('admin.users.index'), 'text-secondary'],
        ['bi-shop', 'Sellers / Approved shops', number_format($stats['sellers']) . ' / ' . number_format($stats['approved_shops']), route('admin.shops.index'), 'text-info'],
        ['bi-lock', 'Locked accounts', number_format($stats['blocked_users']), route('admin.users.index', ['status' => \App\Models\User::STATUS_BLOCKED]), 'text-danger'],
        ['bi-eye-slash', 'Hidden reviews', number_format($stats['hidden_reviews']), route('admin.reviews.index', ['status' => \App\Models\Review::STATUS_HIDDEN]), 'text-danger'],
    ] as [$icon, $label, $value, $url, $accentClass])
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm stat-card h-100">
                <div class="card-body position-relative">
                    <i class="bi {{ $icon }} {{ $accentClass }}"></i>
                    <div class="text-muted small mt-2">{{ $label }}</div>
                    <div class="h5 fw-bold mb-0 mt-1">{{ $value }}</div>
                    @if ($url)
                        <a href="{{ $url }}" class="stretched-link small text-decoration-none d-inline-block mt-2">View details &rarr;</a>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-graph-up-arrow me-2 text-brand"></i>Monthly revenue from completed orders (VND)</h2>
                <span class="badge bg-light text-secondary border">Real time</span>
            </div>
            <div class="card-body">
                @if (empty($revenueLabels))
                    <div class="text-center text-muted py-5">No completed orders yet to chart revenue.</div>
                @else
                    <canvas id="revenueTrendChart" height="120"></canvas>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-pie-chart me-2 text-brand"></i>Products by category</h2>
                <a href="{{ route('admin.categories.index') }}" class="small text-decoration-none">Manage &rarr;</a>
            </div>
            <div class="card-body d-flex flex-column justify-content-center">
                @if (empty($categoryLabels))
                    <div class="text-center text-muted py-5">No categories yet.</div>
                @else
                    <canvas id="categoryPieChart" height="220"></canvas>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-bag-check me-2 text-brand"></i>Recent orders</h2>
        <span class="small text-muted">Showing the {{ $recentOrders->count() }} latest orders</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Order code</th>
                    <th>Customer</th>
                    <th>Shop</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Created at</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentOrders as $order)
                    <tr>
                        <td class="font-monospace fw-semibold">{{ $order->order_code }}</td>
                        <td>
                            <div class="fw-semibold">{{ $order->buyer?->name ?? $order->receiver_name }}</div>
                            <div class="small text-muted">{{ $order->buyer?->email ?? '' }}</div>
                        </td>
                        <td>{{ $order->shop?->name ?? '—' }}</td>
                        <td class="fw-bold">{{ $order->total_formatted }}</td>
                        <td>
                            <span class="badge {{ $order->payment_status === \App\Models\Order::PAY_PAID ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ $order->payment_status }}
                            </span>
                        </td>
                        <td>
                            <span class="badge text-bg-light border text-dark">{{ $order->status_label }}</span>
                        </td>
                        <td class="small text-muted">{{ $order->created_at?->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">There are no orders in the system yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const revCanvas = document.getElementById('revenueTrendChart');
    if (revCanvas && typeof Chart !== 'undefined') {
        new Chart(revCanvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: @json($revenueLabels),
                datasets: [{
                    label: 'Revenue (VND)',
                    data: @json($revenueValues),
                    backgroundColor: 'rgba(181, 101, 29, 0.14)',
                    borderColor: '#b5651d',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#8f4f16',
                    pointRadius: 4,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    const catCanvas = document.getElementById('categoryPieChart');
    if (catCanvas && typeof Chart !== 'undefined') {
        new Chart(catCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: @json($categoryLabels),
                datasets: [{
                    data: @json($categoryCounts),
                    backgroundColor: ['#b5651d', '#d97736', '#e6a15c', '#3b82f6', '#10b981', '#8b5cf6', '#ec4899', '#64748b'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                cutout: '60%'
            }
        });
    }
});
</script>
@endpush
