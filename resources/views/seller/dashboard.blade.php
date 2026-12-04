@extends('layouts.app')

{{-- Seller Dashboard --}}

@section('title', 'Seller Center')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-0">{{ $shop->name }}</h1>
        <span class="text-muted small">Seller Center</span>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if (Route::has('seller.shop.edit'))
            <a href="{{ route('seller.shop.edit') }}" class="btn btn-outline-secondary">
                <i class="bi bi-shop"></i> Shop Profile
            </a>
        @endif
        @if (Route::has('seller.products.create'))
            <a href="{{ route('seller.products.create') }}" class="btn btn-brand">
                <i class="bi bi-plus-lg"></i> Add Product
            </a>
        @endif
    </div>
</div>

<div class="row g-3">
    @foreach ([
        ['bi-box-seam', 'Products', $stats['products'], Route::has('seller.products.index') ? route('seller.products.index') : null],
        ['bi-clock-history', 'Pending Orders', $stats['pending_orders'], Route::has('seller.orders.index') ? route('seller.orders.index') : null],
        ['bi-check2-circle', 'Completed Orders', $stats['completed'], Route::has('seller.orders.index') ? route('seller.orders.index') : null],
        ['bi-cash-coin', 'Revenue', number_format($stats['revenue'], 0, ',', '.') . ' VND', Route::has('seller.orders.index') ? route('seller.orders.index') : null],
    ] as [$icon, $label, $value, $url])
        <div class="col-6 col-lg-3">
            @if ($url)
                <a href="{{ $url }}" class="text-decoration-none text-dark d-block h-100">
            @endif
                <div class="card shadow-sm stat-card h-100">
                    <div class="card-body">
                        <i class="bi {{ $icon }}"></i>
                        <div class="text-muted small mt-2">{{ $label }}</div>
                        <div class="h4 fw-bold mb-0">{{ $value }}</div>
                    </div>
                </div>
            @if ($url)
                </a>
            @endif
        </div>
    @endforeach
</div>

<div class="card shadow-sm mt-4">
    <div class="card-header bg-white">
        <h2 class="h6 fw-bold mb-0">Best-Selling Products</h2>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 60px;">#</th>
                        <th>Product Name</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th class="text-end">Sold</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bestSellingProducts ?? [] as $index => $product)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="fw-medium">{{ $product->name }}</td>
                            <td>{{ number_format($product->price, 0, ',', '.') }} VND</td>
                            <td>{{ $product->stock }}</td>
                            <td class="text-end fw-semibold">{{ (int) ($product->total_sold ?? 0) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No completed sales yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection