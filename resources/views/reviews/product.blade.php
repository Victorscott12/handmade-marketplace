@extends('layouts.app')

@section('title', 'Đánh giá: ' . $product->name)

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Trang chủ</a></li>
        @if (Route::has('products.show'))
            <li class="breadcrumb-item"><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></li>
        @endif
        <li class="breadcrumb-item active" aria-current="page">Đánh giá sản phẩm</li>
    </ol>
</nav>

<div class="card shadow-sm mb-4">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded border" width="72" height="72" style="object-fit: cover;">
            <div>
                <div class="small text-muted">{{ $product->category?->name ?? 'Thủ công' }} &bull; {{ $product->shop?->name ?? '' }}</div>
                <h1 class="h5 fw-bold mb-1">{{ $product->name }}</h1>
                <div class="text-brand fw-bold">{{ $product->price_formatted }}</div>
            </div>
        </div>
        <a href="{{ Route::has('products.show') ? route('products.show', $product) : route('home') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Quay lại
        </a>
    </div>
</div>

@include('reviews._section')
@endsection
