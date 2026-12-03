@extends('layouts.app')

@section('title', 'Cổng thanh toán giả lập')

@push('styles')
    <link href="{{ asset('css/buyer.css') }}" rel="stylesheet">
@endpush

@use('App\Support\OrderLabels')

@section('content')
<div class="auth-card">
    <div class="card shadow">
        <div class="card-header text-center py-3" style="background:#005baa;color:#fff">
            <div class="h5 fw-bold mb-0">VNPAY <span class="fw-normal">· Cổng thanh toán giả lập</span></div>
        </div>
        <div class="card-body p-4">
            <div class="alert alert-warning small">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <strong>Chế độ giả lập.</strong> Chưa cấu hình <code>VNPAY_TMN_CODE</code> / <code>VNPAY_HASH_SECRET</code> trong
                <code>.env</code>, nên trang này thay cho cổng VNPay thật. Không có tiền nào bị trừ.
            </div>

            <dl class="row mb-4">
                <dt class="col-5 text-muted fw-normal">Mã thanh toán</dt><dd class="col-7 fw-semibold">{{ $checkoutCode }}</dd>
                <dt class="col-5 text-muted fw-normal">Số tiền</dt><dd class="col-7 fw-bold text-brand">{{ OrderLabels::money($amount) }}</dd>
            </dl>

            <div class="d-grid gap-2">
                <a href="{{ $successUrl }}" class="btn btn-success"><i class="bi bi-check-circle"></i> Thanh toán thành công</a>
                <a href="{{ $cancelUrl }}" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Hủy giao dịch</a>
            </div>
        </div>
    </div>
</div>
@endsection
