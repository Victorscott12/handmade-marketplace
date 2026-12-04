@extends('layouts.app')

@section('title', 'Order result')

@push('styles')
    <link href="{{ asset('css/buyer.css') }}" rel="stylesheet">
@endpush

@use('App\Support\OrderLabels')
@use('App\Models\Order')

@section('content')
@php
    $allPaid = $orders->every(fn ($o) => $o->payment_status === Order::PAY_PAID);
    $qrUrl = 'https://img.vietqr.io/image/' . rawurlencode($bank['bank_id']) . '-' . rawurlencode($bank['account_no'])
        . '-compact2.png?' . http_build_query(['amount' => $total, 'addInfo' => $checkoutCode, 'accountName' => $bank['account_name']]);
@endphp

<div class="text-center mb-4">
    <i class="bi bi-check-circle-fill success-icon"></i>
    <h1 class="h3 fw-bold mt-2">Order placed successfully!</h1>
    <p class="text-muted mb-0">Payment reference: <strong class="text-body">{{ $checkoutCode }}</strong>.
        We have sent you a confirmation email.</p>
</div>

<div class="row g-4 justify-content-center">
    <div class="col-lg-7">
        {{-- Orders created --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">{{ $orders->count() > 1 ? 'Your orders (' . $orders->count() . ')' : 'Your order' }}</h2>
                @foreach ($orders as $order)
                    <div class="border rounded-3 p-3 mb-2">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div>
                                <a href="{{ route('shop.orders.show', $order) }}" class="fw-semibold text-decoration-none">{{ $order->order_code }}</a>
                                <div class="small text-muted"><i class="bi bi-shop"></i> {{ $order->shop->name }} · {{ $order->items->sum('quantity') }} item(s)</div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-brand">{{ $order->total_formatted }}</div>
                                <x-order-status-badge :order="$order" />
                                <x-payment-status-badge :order="$order" />
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="d-flex justify-content-between mt-3 pt-2 border-top">
                    <span class="fw-bold">Total</span>
                    <span class="h5 fw-bold text-brand mb-0">{{ OrderLabels::money($total) }}</span>
                </div>
            </div>
        </div>

        {{-- Delivery details --}}
        <div class="card shadow-sm">
            <div class="card-body small">
                <h2 class="h6 fw-bold mb-2">Delivering to</h2>
                <div class="fw-semibold">{{ $orders->first()->receiver_name }} · {{ $orders->first()->receiver_phone }}</div>
                <div class="text-muted">{{ $orders->first()->shipping_address }}</div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">
                    <i class="bi {{ OrderLabels::PAYMENT_ICONS[$method] ?? 'bi-wallet2' }} text-brand"></i>
                    {{ OrderLabels::paymentMethod($method) }}
                </h2>

                @if ($allPaid)
                    <div class="alert alert-success mb-0"><i class="bi bi-check-circle"></i> Fully paid. Thank you!</div>

                @elseif ($method === Order::PAYMENT_COD)
                    <p class="mb-0">You will pay <strong class="text-brand">{{ OrderLabels::money($total) }}</strong> in cash when you receive the order.</p>

                @elseif ($method === Order::PAYMENT_BANK_TRANSFER && $needsPayment)
                    <p class="small text-muted">Scan the QR code with your banking app, or transfer using the details below.
                        Please keep the <strong>transfer note exactly as shown</strong> so the seller can match your payment.</p>
                    <div class="qr-box text-center mb-3">
                        <img src="{{ $qrUrl }}" alt="Bank transfer QR code" loading="lazy">
                    </div>
                    <dl class="row small mb-0">
                        <dt class="col-5 text-muted fw-normal">Bank</dt><dd class="col-7 fw-semibold">{{ $bank['bank_name'] }}</dd>
                        <dt class="col-5 text-muted fw-normal">Account number</dt>
                        <dd class="col-7 fw-semibold copy-field">{{ $bank['account_no'] }}
                            <button type="button" class="btn btn-link btn-sm p-0 ms-1" data-copy="{{ $bank['account_no'] }}" title="Copy"><i class="bi bi-clipboard"></i></button></dd>
                        <dt class="col-5 text-muted fw-normal">Account holder</dt><dd class="col-7 fw-semibold">{{ $bank['account_name'] }}</dd>
                        <dt class="col-5 text-muted fw-normal">Amount</dt>
                        <dd class="col-7 fw-semibold text-brand">{{ OrderLabels::money($total) }}
                            <button type="button" class="btn btn-link btn-sm p-0 ms-1" data-copy="{{ $total }}" title="Copy"><i class="bi bi-clipboard"></i></button></dd>
                        <dt class="col-5 text-muted fw-normal">Transfer note</dt>
                        <dd class="col-7 fw-semibold copy-field">{{ $checkoutCode }}
                            <button type="button" class="btn btn-link btn-sm p-0 ms-1" data-copy="{{ $checkoutCode }}" title="Copy"><i class="bi bi-clipboard"></i></button></dd>
                    </dl>
                    <div class="alert alert-warning small mt-3 mb-0"><i class="bi bi-hourglass-split"></i>
                        The seller will confirm your order once the money is received.</div>

                @elseif ($method === Order::PAYMENT_VNPAY && $needsPayment)
                    <p class="small text-muted">Your order has not been paid yet. Complete the VNPay payment so the seller can process it.</p>
                    @if ($vnpayMode !== 'off')
                        <a href="{{ route('shop.payment.vnpay.start', $checkoutCode) }}" class="btn btn-brand w-100">
                            <i class="bi bi-credit-card-2-front"></i> Pay {{ OrderLabels::money($total) }} with VNPay
                        </a>
                    @else
                        <div class="alert alert-secondary small mb-0">VNPay is currently unavailable.</div>
                    @endif
                @endif
            </div>
        </div>

        <div class="d-grid gap-2">
            <a href="{{ $orders->count() === 1 ? route('shop.orders.show', $orders->first()) : route('shop.orders.index') }}" class="btn btn-outline-brand">
                <i class="bi bi-receipt"></i> Track order
            </a>
            <a href="{{ route('home') }}" class="btn btn-brand">Continue shopping</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var text = btn.dataset.copy, icon = btn.querySelector('i');
        var done = function () {
            icon.className = 'bi bi-check2 text-success';
            setTimeout(function () { icon.className = 'bi bi-clipboard'; }, 1500);
        };
        if (navigator.clipboard) { navigator.clipboard.writeText(text).then(done); }
    });
});
</script>
@endpush
