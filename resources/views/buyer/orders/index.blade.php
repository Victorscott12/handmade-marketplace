@extends('layouts.app')

@section('title', 'Đơn hàng của tôi')

@push('styles')
    <link href="{{ asset('css/buyer.css') }}" rel="stylesheet">
@endpush

@use('App\Support\OrderLabels')
@use('App\Models\Order')

@section('content')
@php
    $tabs = ['' => 'Tất cả'] + Order::STATUS_LABELS;
    $totalAll = $counts->sum();
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 fw-bold mb-0"><i class="bi bi-receipt text-brand"></i> Đơn hàng của tôi</h1>
    <form method="GET" action="{{ route('shop.orders.index') }}" class="d-flex gap-2" role="search">
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <input type="search" name="q" value="{{ $keyword }}" class="form-control form-control-sm" placeholder="Tìm theo mã đơn..." style="min-width: 220px">
        <button class="btn btn-sm btn-brand"><i class="bi bi-search"></i></button>
    </form>
</div>

{{-- Tab lọc theo trạng thái --}}
<ul class="nav nav-pills flex-nowrap overflow-auto pb-2 mb-3 gap-1">
    @foreach ($tabs as $key => $label)
        @php
            $active = ($status ?? '') === (string) $key;
            $count = $key === '' ? $totalAll : ($counts[$key] ?? 0);
        @endphp
        <li class="nav-item">
            <a class="nav-link text-nowrap {{ $active ? 'active bg-brand-soft text-brand fw-semibold border border-warning-subtle' : 'text-body' }}"
               href="{{ route('shop.orders.index', array_filter(['status' => $key, 'q' => $keyword])) }}">
                {{ $label }} @if ($count > 0)<span class="badge rounded-pill text-bg-light border">{{ $count }}</span>@endif
            </a>
        </li>
    @endforeach
</ul>

@forelse ($orders as $order)
    @php
        $shownItems = $order->items->take(3);
        $moreItems = $order->items->count() - $shownItems->count();
        $payableVnpay = $order->payment_method === Order::PAYMENT_VNPAY
            && $order->status === Order::STATUS_PENDING
            && in_array($order->payment_status, [Order::PAY_UNPAID, Order::PAY_FAILED], true);
    @endphp
    <div class="card shadow-sm order-card mb-3">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <i class="bi bi-shop text-brand"></i> <span class="fw-semibold">{{ $order->shop->name }}</span>
                <span class="text-muted small ms-2">{{ $order->order_code }} · {{ $order->created_at->format('d/m/Y H:i') }}</span>
            </div>
            <div class="d-flex gap-1">
                <x-order-status-badge :order="$order" />
                <x-payment-status-badge :order="$order" />
            </div>
        </div>

        <div class="card-body">
            @foreach ($shownItems as $item)
                <div class="d-flex gap-3 align-items-center mb-2">
                    <img src="{{ OrderLabels::itemImage($item) }}" alt="" class="order-thumb">
                    <div class="flex-grow-1">
                        <div class="fw-semibold small">{{ $item->product_name }}</div>
                        <div class="small text-muted">x{{ $item->quantity }}</div>
                    </div>
                    <div class="small">{{ OrderLabels::money($item->price) }}</div>
                </div>
            @endforeach
            @if ($moreItems > 0)
                <div class="small text-muted">và {{ $moreItems }} sản phẩm khác...</div>
            @endif
        </div>

        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>Thành tiền: <span class="h6 fw-bold text-brand mb-0">{{ $order->total_formatted }}</span>
                <span class="small text-muted ms-1">({{ OrderLabels::paymentMethod($order->payment_method) }})</span></div>
            <div class="d-flex flex-wrap gap-2">
                @if ($payableVnpay && $vnpayMode !== 'off')
                    <a href="{{ route('shop.payment.vnpay.start', $order->checkout_code) }}" class="btn btn-sm btn-brand">Thanh toán lại</a>
                @endif
                @if (in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true))
                    <form method="POST" action="{{ route('shop.orders.reorder', $order) }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-brand"><i class="bi bi-arrow-repeat"></i> Mua lại</button>
                    </form>
                @endif
                <a href="{{ route('shop.orders.show', $order) }}" class="btn btn-sm btn-outline-secondary">Xem chi tiết</a>
            </div>
        </div>
    </div>
@empty
    <div class="card shadow-sm text-center py-5">
        <div class="card-body">
            <i class="bi bi-inbox text-brand" style="font-size: 3.5rem"></i>
            <h2 class="h6 fw-bold mt-3">
                @if ($status || $keyword) Không có đơn hàng phù hợp @else Bạn chưa có đơn hàng nào @endif
            </h2>
            <a href="{{ route('home') }}" class="btn btn-brand mt-2">Mua sắm ngay</a>
        </div>
    </div>
@endforelse

<div class="mt-3">{{ $orders->links() }}</div>
@endsection
