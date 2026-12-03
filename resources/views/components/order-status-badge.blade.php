{{-- Huy hiệu trạng thái đơn. Dùng: <x-order-status-badge :order="$order" /> (TV5 cũng dùng lại được) --}}
@props(['order'])
@php
    $color = \App\Support\OrderLabels::STATUS_COLORS[$order->status] ?? 'secondary';
@endphp
<span {{ $attributes->merge(['class' => "badge rounded-pill text-bg-{$color}"]) }}>{{ $order->status_label }}</span>
