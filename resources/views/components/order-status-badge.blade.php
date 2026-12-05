{{-- Order status badge. Usage: <x-order-status-badge :order="$order" /> (TV5 can reuse it too) --}}
@props(['order'])
@php
    $color = \App\Support\OrderLabels::STATUS_COLORS[$order->status] ?? 'secondary';
@endphp
<span {{ $attributes->merge(['class' => "badge rounded-pill text-bg-{$color}"]) }}>{{ \App\Support\OrderLabels::status($order->status) }}</span>
