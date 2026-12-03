{{-- Huy hiệu trạng thái thanh toán. Dùng: <x-payment-status-badge :order="$order" /> --}}
@props(['order'])
@php
    $color = \App\Support\OrderLabels::PAYMENT_STATUS_COLORS[$order->payment_status] ?? 'secondary';
@endphp
<span {{ $attributes->merge(['class' => "badge rounded-pill text-bg-{$color}"]) }}>{{ \App\Support\OrderLabels::paymentStatus($order->payment_status) }}</span>
