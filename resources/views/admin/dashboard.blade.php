@extends('layouts.app')

@section('title', 'Quản trị hệ thống')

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
        <h1 class="h4 fw-bold mb-1">Thống kê tổng quan hệ thống</h1>
        <p class="text-muted small mb-0">Theo dõi doanh thu, đơn hàng, cửa hàng và hàng đợi kiểm duyệt.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-clockwise me-1"></i> Làm mới
    </a>
</div>

@php($totalPending = $stats['pending_shops'] + $stats['pending_products'])
@if ($totalPending > 0)
    <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 shadow-sm mb-4" role="alert">
        <div>
            <i class="bi bi-bell-fill me-2"></i>
            Có <strong>{{ $stats['pending_shops'] }}</strong> cửa hàng và <strong>{{ $stats['pending_products'] }}</strong> sản phẩm đang chờ quản trị viên duyệt.
        </div>
        <div class="d-flex gap-2">
            @if ($stats['pending_shops'] > 0)
                <a href="{{ route('admin.shops.index', ['status' => \App\Models\Shop::STATUS_PENDING]) }}" class="btn btn-sm btn-dark">Duyệt cửa hàng</a>
            @endif
            @if ($stats['pending_products'] > 0)
                <a href="{{ route('admin.products.index', ['status' => \App\Models\Product::STATUS_PENDING]) }}" class="btn btn-sm btn-outline-dark">Duyệt sản phẩm</a>
            @endif
        </div>
    </div>
@endif

<div class="row g-3 mb-4">
    @foreach ([
        ['bi-cash-coin', 'Doanh thu (đơn hoàn thành)', number_format($stats['revenue'], 0, ',', '.') . ' đ', null, 'text-success'],
        ['bi-receipt', 'Tổng đơn hàng', number_format($stats['orders']), null, 'text-primary'],
        ['bi-hourglass-split', 'Cửa hàng chờ duyệt', number_format($stats['pending_shops']), route('admin.shops.index', ['status' => \App\Models\Shop::STATUS_PENDING]), 'text-warning'],
        ['bi-box-seam', 'Sản phẩm chờ duyệt', number_format($stats['pending_products']), route('admin.products.index', ['status' => \App\Models\Product::STATUS_PENDING]), 'text-warning'],
        ['bi-people', 'Tổng người dùng', number_format($stats['users']), route('admin.users.index'), 'text-secondary'],
        ['bi-shop', 'Nghệ nhân / Shop đã duyệt', number_format($stats['sellers']) . ' / ' . number_format($stats['approved_shops']), route('admin.shops.index'), 'text-info'],
        ['bi-lock', 'Tài khoản đang khóa', number_format($stats['blocked_users']), route('admin.users.index', ['status' => \App\Models\User::STATUS_BLOCKED]), 'text-danger'],
        ['bi-eye-slash', 'Đánh giá đã ẩn', number_format($stats['hidden_reviews']), route('admin.reviews.index', ['status' => \App\Models\Review::STATUS_HIDDEN]), 'text-danger'],
    ] as [$icon, $label, $value, $url, $accentClass])
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm stat-card h-100">
                <div class="card-body position-relative">
                    <i class="bi {{ $icon }} {{ $accentClass }}"></i>
                    <div class="text-muted small mt-2">{{ $label }}</div>
                    <div class="h5 fw-bold mb-0 mt-1">{{ $value }}</div>
                    @if ($url)
                        <a href="{{ $url }}" class="stretched-link small text-decoration-none d-inline-block mt-2">Xem chi tiết &rarr;</a>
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
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-graph-up-arrow me-2 text-brand"></i>Doanh thu đơn hoàn thành theo tháng (VND)</h2>
                <span class="badge bg-light text-secondary border">Thời gian thực</span>
            </div>
            <div class="card-body">
                @if (empty($revenueLabels))
                    <div class="text-center text-muted py-5">Chưa có đơn hàng hoàn thành để vẽ biểu đồ doanh thu.</div>
                @else
                    <canvas id="revenueTrendChart" height="120"></canvas>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-pie-chart me-2 text-brand"></i>Sản phẩm theo danh mục</h2>
                <a href="{{ route('admin.categories.index') }}" class="small text-decoration-none">Quản lý &rarr;</a>
            </div>
            <div class="card-body d-flex flex-column justify-content-center">
                @if (empty($categoryLabels))
                    <div class="text-center text-muted py-5">Chưa có danh mục.</div>
                @else
                    <canvas id="categoryPieChart" height="220"></canvas>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-bag-check me-2 text-brand"></i>Đơn hàng gần đây</h2>
        <span class="small text-muted">Hiển thị {{ $recentOrders->count() }} đơn mới nhất</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Cửa hàng</th>
                    <th>Tổng tiền</th>
                    <th>Thanh toán</th>
                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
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
                        <td colspan="7" class="text-center text-muted py-4">Chưa có đơn hàng nào trong hệ thống.</td>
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
                    label: 'Doanh thu (VND)',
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
