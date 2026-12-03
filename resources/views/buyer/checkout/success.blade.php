@extends('layouts.app')

@section('title', 'Kết quả đặt hàng')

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
    <h1 class="h3 fw-bold mt-2">Đặt hàng thành công!</h1>
    <p class="text-muted mb-0">Mã lần thanh toán: <strong class="text-body">{{ $checkoutCode }}</strong>.
        Chúng tôi đã gửi email xác nhận cho bạn.</p>
</div>

<div class="row g-4 justify-content-center">
    <div class="col-lg-7">
        {{-- Các đơn đã tạo --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">{{ $orders->count() > 1 ? 'Các đơn hàng của bạn (' . $orders->count() . ')' : 'Đơn hàng của bạn' }}</h2>
                @foreach ($orders as $order)
                    <div class="border rounded-3 p-3 mb-2">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div>
                                <a href="{{ route('shop.orders.show', $order) }}" class="fw-semibold text-decoration-none">{{ $order->order_code }}</a>
                                <div class="small text-muted"><i class="bi bi-shop"></i> {{ $order->shop->name }} · {{ $order->items->sum('quantity') }} sản phẩm</div>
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
                    <span class="fw-bold">Tổng cộng</span>
                    <span class="h5 fw-bold text-brand mb-0">{{ OrderLabels::money($total) }}</span>
                </div>
            </div>
        </div>

        {{-- Giao tới --}}
        <div class="card shadow-sm">
            <div class="card-body small">
                <h2 class="h6 fw-bold mb-2">Giao tới</h2>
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
                    <div class="alert alert-success mb-0"><i class="bi bi-check-circle"></i> Đã thanh toán đầy đủ. Cảm ơn bạn!</div>

                @elseif ($method === Order::PAYMENT_COD)
                    <p class="mb-0">Bạn sẽ thanh toán <strong class="text-brand">{{ OrderLabels::money($total) }}</strong> bằng tiền mặt khi nhận hàng.</p>

                @elseif ($method === Order::PAYMENT_BANK_TRANSFER && $needsPayment)
                    <p class="small text-muted">Quét mã QR bằng ứng dụng ngân hàng, hoặc chuyển khoản theo thông tin dưới đây.
                        Vui lòng giữ <strong>nguyên nội dung chuyển khoản</strong> để người bán đối soát.</p>
                    <div class="qr-box text-center mb-3">
                        <img src="{{ $qrUrl }}" alt="Mã QR chuyển khoản" loading="lazy">
                    </div>
                    <dl class="row small mb-0">
                        <dt class="col-5 text-muted fw-normal">Ngân hàng</dt><dd class="col-7 fw-semibold">{{ $bank['bank_name'] }}</dd>
                        <dt class="col-5 text-muted fw-normal">Số tài khoản</dt>
                        <dd class="col-7 fw-semibold copy-field">{{ $bank['account_no'] }}
                            <button type="button" class="btn btn-link btn-sm p-0 ms-1" data-copy="{{ $bank['account_no'] }}" title="Sao chép"><i class="bi bi-clipboard"></i></button></dd>
                        <dt class="col-5 text-muted fw-normal">Chủ tài khoản</dt><dd class="col-7 fw-semibold">{{ $bank['account_name'] }}</dd>
                        <dt class="col-5 text-muted fw-normal">Số tiền</dt>
                        <dd class="col-7 fw-semibold text-brand">{{ OrderLabels::money($total) }}
                            <button type="button" class="btn btn-link btn-sm p-0 ms-1" data-copy="{{ $total }}" title="Sao chép"><i class="bi bi-clipboard"></i></button></dd>
                        <dt class="col-5 text-muted fw-normal">Nội dung</dt>
                        <dd class="col-7 fw-semibold copy-field">{{ $checkoutCode }}
                            <button type="button" class="btn btn-link btn-sm p-0 ms-1" data-copy="{{ $checkoutCode }}" title="Sao chép"><i class="bi bi-clipboard"></i></button></dd>
                    </dl>
                    <div class="alert alert-warning small mt-3 mb-0"><i class="bi bi-hourglass-split"></i>
                        Đơn sẽ được người bán xác nhận sau khi nhận được tiền.</div>

                @elseif ($method === Order::PAYMENT_VNPAY && $needsPayment)
                    <p class="small text-muted">Đơn của bạn chưa được thanh toán. Hoàn tất thanh toán qua VNPay để người bán xử lý đơn.</p>
                    @if ($vnpayMode !== 'off')
                        <a href="{{ route('shop.payment.vnpay.start', $checkoutCode) }}" class="btn btn-brand w-100">
                            <i class="bi bi-credit-card-2-front"></i> Thanh toán {{ OrderLabels::money($total) }} với VNPay
                        </a>
                    @else
                        <div class="alert alert-secondary small mb-0">VNPay hiện chưa khả dụng.</div>
                    @endif
                @endif
            </div>
        </div>

        <div class="d-grid gap-2">
            <a href="{{ $orders->count() === 1 ? route('shop.orders.show', $orders->first()) : route('shop.orders.index') }}" class="btn btn-outline-brand">
                <i class="bi bi-receipt"></i> Theo dõi đơn hàng
            </a>
            <a href="{{ route('home') }}" class="btn btn-brand">Tiếp tục mua sắm</a>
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
