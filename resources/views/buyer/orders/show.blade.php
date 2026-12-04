@extends('layouts.app')

@section('title', 'Order ' . $order->order_code)

@push('styles')
    <link href="{{ asset('css/buyer.css') }}" rel="stylesheet">
@endpush

@use('App\Support\OrderLabels')
@use('App\Models\Order')

@section('content')
@php
    $steps = [
        Order::STATUS_PENDING   => ['bi-hourglass-split', 'Pending'],
        Order::STATUS_CONFIRMED => ['bi-clipboard-check', 'Confirmed'],
        Order::STATUS_SHIPPING  => ['bi-truck', 'Shipping'],
        Order::STATUS_COMPLETED => ['bi-bag-check', 'Completed'],
    ];
    $stepKeys = array_keys($steps);
    $currentIndex = array_search($order->status, $stepKeys, true);   // false if cancelled
    $isCancelled = $order->status === Order::STATUS_CANCELLED;

    $payableVnpay = $order->payment_method === Order::PAYMENT_VNPAY
        && $order->status === Order::STATUS_PENDING
        && in_array($order->payment_status, [Order::PAY_UNPAID, Order::PAY_FAILED], true);
    $bankPending = $order->payment_method === Order::PAYMENT_BANK_TRANSFER
        && ! $isCancelled && $order->payment_status !== Order::PAY_PAID;
@endphp

<nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="{{ route('shop.orders.index') }}">My orders</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $order->order_code }}</li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Order {{ $order->order_code }}</h1>
        <div class="text-muted small">Placed at {{ $order->created_at->format('H:i d/m/Y') }} · Shop: <strong>{{ $order->shop->name }}</strong></div>
    </div>
    <div class="d-flex gap-1">
        <x-order-status-badge :order="$order" class="fs-6" />
        <x-payment-status-badge :order="$order" class="fs-6" />
    </div>
</div>

{{-- ============ PROGRESS BAR ============ --}}
<div class="card shadow-sm mb-4">
    <div class="card-body py-4">
        @if ($isCancelled)
            <div class="alert alert-secondary mb-0">
                <i class="bi bi-x-octagon-fill"></i> <strong>Order cancelled.</strong>
                @if ($order->cancel_reason) <span class="text-muted">Reason: {{ $order->cancel_reason }}</span>@endif
            </div>
        @else
            <ol class="order-steps">
                @foreach ($steps as $key => [$icon, $label])
                    @php $i = array_search($key, $stepKeys, true); @endphp
                    <li class="{{ $i <= $currentIndex ? 'done' : '' }} {{ $i === $currentIndex ? 'current' : '' }}">
                        <span class="dot"><i class="bi {{ $icon }}"></i></span><br>{{ $label }}
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- ============ ITEMS ============ --}}
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Items</div>
            <div class="list-group list-group-flush">
                @foreach ($order->items as $item)
                    @php
                        $product = $item->product;
                        $linkable = $product && ! $product->trashed() && Route::has('products.show');
                    @endphp
                    <div class="list-group-item">
                        <div class="d-flex gap-3 align-items-center">
                            <img src="{{ OrderLabels::itemImage($item) }}" alt="" class="cart-thumb">
                            <div class="flex-grow-1">
                                <div class="fw-semibold">
                                    @if ($linkable)
                                        <a href="{{ route('products.show', $product) }}" class="text-decoration-none text-body">{{ $item->product_name }}</a>
                                    @else
                                        {{ $item->product_name }}
                                    @endif
                                </div>
                                <div class="small text-muted">{{ OrderLabels::money($item->price) }} × {{ $item->quantity }}</div>
                                @if ($order->status === Order::STATUS_COMPLETED && $linkable)
                                    <a href="{{ route('products.show', $product) }}#reviews" class="small text-decoration-none"><i class="bi bi-star"></i> Review this product</a>
                                @endif
                            </div>
                            <div class="fw-bold">{{ OrderLabels::money($item->subtotal) }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ============ HISTORY ============ --}}
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">Order history</div>
            <div class="card-body">
                <ul class="timeline mb-0">
                    @foreach ($histories->reverse() as $h)
                        <li>
                            <div class="fw-semibold small">{{ \App\Support\OrderLabels::status($h->status) }}
                                <span class="text-muted fw-normal">· {{ $h->created_at->format('H:i d/m/Y') }}</span></div>
                            @if ($h->note)<div class="small text-muted">{{ $h->note }}</div>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Payment --}}
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Payment</h2>
                <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Subtotal</span><span>{{ OrderLabels::money($order->subtotal) }}</span></div>
                <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Shipping</span>
                    <span>{{ $order->shipping_fee == 0 ? 'Free' : OrderLabels::money($order->shipping_fee) }}</span></div>
                <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-2">
                    <span class="fw-bold">Total</span><span class="h5 fw-bold text-brand mb-0">{{ $order->total_formatted }}</span>
                </div>
                <div class="small text-muted mt-3"><i class="bi {{ OrderLabels::PAYMENT_ICONS[$order->payment_method] ?? 'bi-wallet2' }}"></i>
                    {{ OrderLabels::paymentMethod($order->payment_method) }}</div>

                @php $paid = $order->payments->firstWhere('status', \App\Models\Payment::STATUS_SUCCESS); @endphp
                @if ($paid && $paid->transaction_code)
                    <div class="small text-muted">Transaction ID: <span class="copy-field">{{ $paid->transaction_code }}</span></div>
                @endif

                @if ($payableVnpay && $vnpayMode !== 'off')
                    <a href="{{ route('shop.payment.vnpay.start', $order->checkout_code) }}" class="btn btn-brand w-100 mt-3">
                        <i class="bi bi-credit-card-2-front"></i> Pay with VNPay</a>
                @endif

                @if ($bankPending)
                    <div class="alert alert-warning small mt-3 mb-0">
                        <div class="fw-semibold mb-1"><i class="bi bi-bank"></i> Transfer to:</div>
                        {{ $bank['bank_name'] }}<br>
                        STK: <strong class="copy-field">{{ $bank['account_no'] }}</strong> ({{ $bank['account_name'] }})<br>
                        Transfer note: <strong class="copy-field">{{ $order->checkout_code }}</strong>
                    </div>
                @endif
            </div>
        </div>

        {{-- Delivery --}}
        <div class="card shadow-sm mb-3">
            <div class="card-body small">
                <h2 class="h6 fw-bold mb-2">Delivery address</h2>
                <div class="fw-semibold">{{ $order->receiver_name }}</div>
                <div class="text-muted">{{ $order->receiver_phone }}</div>
                <div class="text-muted">{{ $order->shipping_address }}</div>
                @if ($order->note)
                    <div class="border-top mt-2 pt-2"><span class="text-muted">Note:</span> {{ $order->note }}</div>
                @endif
            </div>
        </div>

        {{-- Actions --}}
        <div class="d-grid gap-2">
            @if ($order->canBeCancelledByBuyer())
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal">
                    <i class="bi bi-x-circle"></i> Cancel order</button>
            @elseif (! $isCancelled && $order->status !== Order::STATUS_COMPLETED)
                <div class="small text-muted text-center">The seller has already processed this order, so it cannot be cancelled.</div>
            @endif

            @if (in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true))
                <form method="POST" action="{{ route('shop.orders.reorder', $order) }}">
                    @csrf
                    <button class="btn btn-brand w-100"><i class="bi bi-arrow-repeat"></i> Buy this order again</button>
                </form>
            @endif
            <a href="{{ route('shop.orders.index') }}" class="btn btn-outline-secondary">Back to list</a>
        </div>
    </div>
</div>

{{-- ============ CANCEL ORDER MODAL ============ --}}
@if ($order->canBeCancelledByBuyer())
<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('shop.orders.cancel', $order) }}" class="modal-content">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h2 class="modal-title h5" id="cancelModalLabel">Cancel order {{ $order->order_code }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">The items will go back to stock. Please tell us why so we can serve you better.</p>
                <div class="mb-3">
                    <label for="reason" class="form-label">Reason for cancelling <span class="text-danger">*</span></label>
                    <select name="reason" id="reason" class="form-select @error('reason') is-invalid @enderror" required>
                        <option value="">-- Choose a reason --</option>
                        @foreach (OrderLabels::CANCEL_REASONS as $reason)
                            <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ $reason }}</option>
                        @endforeach
                    </select>
                    @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label for="detail" class="form-label">More details <span class="text-muted small">(optional)</span></label>
                    <textarea name="detail" id="detail" rows="2" maxlength="200" class="form-control">{{ old('detail') }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Keep order</button>
                <button type="submit" class="btn btn-danger">Confirm cancellation</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@if ($errors->has('reason'))
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new bootstrap.Modal(document.getElementById('cancelModal')).show();
        });
    </script>
    @endpush
@endif
