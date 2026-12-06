@extends('layouts.app')

@section('title', 'Shop pending approval')

@section('content')
<div class="card shadow-sm mx-auto text-center" style="max-width: 560px">
    <div class="card-body p-5">
        @if ($shop->status === \App\Models\Shop::STATUS_PENDING)
            <i class="bi bi-hourglass-split text-brand" style="font-size: 3rem"></i>
            <h1 class="h4 fw-bold mt-3">Shop pending approval</h1>
            <p class="text-muted">
                Your request to open <strong>{{ $shop->name }}</strong> has been submitted.
                You'll get access to the Seller Center as soon as an admin approves it.
            </p>
        @elseif ($shop->status === \App\Models\Shop::STATUS_REJECTED)
            <i class="bi bi-x-circle text-danger" style="font-size: 3rem"></i>
            <h1 class="h4 fw-bold mt-3">Shop not approved</h1>
            <p class="text-muted mb-1">Reason: {{ $shop->reject_reason ?: 'None given' }}</p>
        @else
            <i class="bi bi-slash-circle text-danger" style="font-size: 3rem"></i>
            <h1 class="h4 fw-bold mt-3">Shop is suspended</h1>
            <p class="text-muted">Please contact an administrator.</p>
        @endif

        <a href="{{ route('home') }}" class="btn btn-outline-brand mt-3">Back to home</a>
    </div>
</div>
@endsection
