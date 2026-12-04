@php
    $navPendingShops = $navPendingShops ?? \App\Models\Shop::where('status', \App\Models\Shop::STATUS_PENDING)->count();
    $navPendingProducts = $navPendingProducts ?? \App\Models\Product::where('status', \App\Models\Product::STATUS_PENDING)->count();
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <span class="badge bg-danger-subtle text-danger border border-danger-subtle me-2">QUẢN TRỊ VIÊN</span>
        <span class="text-muted small">Trung tâm điều hành Handmade Market</span>
    </div>
</div>

<ul class="nav nav-pills flex-wrap gap-2 bg-white p-2 rounded-3 border shadow-sm mb-4">
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active bg-brand text-white' : 'text-dark' }}"
           href="{{ route('admin.dashboard') }}">
            <i class="bi bi-speedometer2 me-1"></i> Tổng quan
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active bg-brand text-white' : 'text-dark' }}"
           href="{{ route('admin.users.index') }}">
            <i class="bi bi-people me-1"></i> Người dùng
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.shops.*') ? 'active bg-brand text-white' : 'text-dark' }}"
           href="{{ route('admin.shops.index') }}">
            <i class="bi bi-shop me-1"></i> Duyệt cửa hàng
            @if ($navPendingShops > 0)
                <span class="badge rounded-pill text-bg-warning ms-1">{{ $navPendingShops }}</span>
            @endif
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.products.*') ? 'active bg-brand text-white' : 'text-dark' }}"
           href="{{ route('admin.products.index') }}">
            <i class="bi bi-box-seam me-1"></i> Duyệt sản phẩm
            @if ($navPendingProducts > 0)
                <span class="badge rounded-pill text-bg-warning ms-1">{{ $navPendingProducts }}</span>
            @endif
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active bg-brand text-white' : 'text-dark' }}"
           href="{{ route('admin.categories.index') }}">
            <i class="bi bi-tags me-1"></i> Danh mục
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.reviews.*') ? 'active bg-brand text-white' : 'text-dark' }}"
           href="{{ route('admin.reviews.index') }}">
            <i class="bi bi-star-half me-1"></i> Đánh giá
        </a>
    </li>
</ul>

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon me-1"></i> Vui lòng kiểm tra lại dữ liệu:</div>
        <ul class="mb-0 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
    </div>
@endif
