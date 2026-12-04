@extends('layouts.app')

@section('title', 'Mock payment gateway')

@push('styles')
    <link href="{{ asset('css/buyer.css') }}" rel="stylesheet">
@endpush

@use('App\Support\OrderLabels')

@section('content')
<div class="auth-card">
    <div class="card shadow">
        <div class="card-header text-center py-3" style="background:#005baa;color:#fff">
            <div class="h5 fw-bold mb-0">VNPAY <span class="fw-normal">· Mock payment gateway</span></div>
        </div>
        <div class="card-body p-4">
            <div class="alert alert-warning small">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <strong>Mock mode.</strong> <code>VNPAY_TMN_CODE</code> / <code>VNPAY_HASH_SECRET</code> are not set in
                <code>.env</code>, so this page stands in for the real VNPay gateway. No money is charged.
            </div>

            <dl class="row mb-4">
                <dt class="col-5 text-muted fw-normal">Payment reference</dt><dd class="col-7 fw-semibold">{{ $checkoutCode }}</dd>
                <dt class="col-5 text-muted fw-normal">Amount</dt><dd class="col-7 fw-bold text-brand">{{ OrderLabels::money($amount) }}</dd>
            </dl>

            <div class="d-grid gap-2">
                <a href="{{ $successUrl }}" class="btn btn-success"><i class="bi bi-check-circle"></i> Payment successful</a>
                <a href="{{ $cancelUrl }}" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Cancel transaction</a>
            </div>
        </div>
    </div>
</div>
@endsection
