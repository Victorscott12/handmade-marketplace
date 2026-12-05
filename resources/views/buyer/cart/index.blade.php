@extends('layouts.app')

@section('title', 'Shopping cart')

@push('styles')
    <link href="{{ asset('css/buyer.css') }}" rel="stylesheet">
@endpush

@use('App\Support\OrderLabels')

@section('content')
@php
    $threshold = (int) config('checkout.shipping.free_threshold');
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h4 fw-bold mb-0"><i class="bi bi-bag text-brand"></i> Shopping cart
        @if ($summary['item_count'] > 0)
            <span class="text-muted fs-6 fw-normal">({{ $summary['item_count'] }} {{ \Illuminate\Support\Str::plural('item', $summary['item_count']) }})</span>
        @endif
    </h1>
    <a href="{{ Route::has('products.index') ? route('products.index') : route('home') }}" class="btn btn-outline-brand btn-sm">
        <i class="bi bi-arrow-left"></i> Continue shopping
    </a>
</div>

@if ($summary['item_count'] === 0)
    <div class="card shadow-sm text-center py-5">
        <div class="card-body">
            <i class="bi bi-bag-heart text-brand" style="font-size: 4rem"></i>
            <h2 class="h5 fw-bold mt-3">Your cart is empty</h2>
            <p class="text-muted">Discover unique handmade pieces from Vietnamese artisans.</p>
            <a href="{{ route('home') }}" class="btn btn-brand">Browse products</a>
        </div>
    </div>
@else
<div class="row g-4">
    {{-- ============ ITEMS, GROUPED BY SELLER ============ --}}
    <div class="col-lg-8">
        @foreach ($summary['groups'] as $group)
            <div class="card shadow-sm cart-shop-card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-shop text-brand me-1"></i>
                        @if (Route::has('shops.show'))
                            <a href="{{ route('shops.show', $group['shop']) }}" class="text-decoration-none text-body">{{ $group['shop']->name }}</a>
                        @else
                            {{ $group['shop']->name }}
                        @endif
                    </span>
                    <span class="small text-muted">Shipped as a separate order</span>
                </div>

                <div class="list-group list-group-flush">
                    @foreach ($group['items'] as $item)
                        @php
                            $product = $item->product;
                            $linkable = ! $product->trashed() && Route::has('products.show');
                            $maxQty = max(1, min($product->stock, (int) config('checkout.max_quantity_per_item', 99)));
                        @endphp
                        <div class="list-group-item cart-item {{ $item->issue ? 'has-issue' : '' }}">
                            <div class="row g-3 align-items-center">
                                <div class="col-auto">
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="cart-thumb">
                                </div>
                                <div class="col">
                                    <div class="fw-semibold">
                                        @if ($linkable)
                                            <a href="{{ route('products.show', $product) }}" class="text-decoration-none text-body">{{ $product->name }}</a>
                                        @else
                                            {{ $product->name }}
                                        @endif
                                    </div>
                                    <div class="text-brand fw-bold">{{ $product->price_formatted }}</div>
                                    @if ($item->issue)
                                        <div class="small text-danger mt-1"><i class="bi bi-exclamation-triangle-fill"></i> {{ $item->issue }}</div>
                                    @elseif ($product->stock <= 5)
                                        <div class="small text-warning-emphasis mt-1">Only {{ $product->stock }} left</div>
                                    @endif
                                </div>
                                <div class="col-12 col-sm-auto d-flex align-items-center justify-content-between gap-3">
                                    @if ($product->trashed() || $product->status !== \App\Models\Product::STATUS_ACTIVE)
                                        <span class="text-muted small">No longer available</span>
                                    @else
                                        <form method="POST" action="{{ route('shop.cart.update', $item) }}" class="qty-form">
                                            @csrf
                                            @method('PATCH')
                                            <div class="input-group input-group-sm qty-group">
                                                <button type="button" class="btn btn-outline-secondary" data-step="-1" aria-label="Decrease">−</button>
                                                <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ $maxQty }}"
                                                       class="form-control" aria-label="Quantity">
                                                <button type="button" class="btn btn-outline-secondary" data-step="1" aria-label="Increase">+</button>
                                            </div>
                                            <noscript><button class="btn btn-sm btn-outline-brand mt-1">Update</button></noscript>
                                        </form>
                                    @endif

                                    <div class="text-end" style="min-width: 110px">
                                        <div class="fw-bold">{{ OrderLabels::money($item->subtotal) }}</div>
                                        <form method="POST" action="{{ route('shop.cart.destroy', $item) }}" class="d-inline"
                                              onsubmit="return confirm('Remove this item from your cart?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-link btn-sm text-danger p-0 text-decoration-none"><i class="bi bi-trash"></i> Remove</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="card-footer bg-white small d-flex flex-wrap justify-content-between gap-2">
                    <span class="text-muted">
                        @if ($group['shipping'] === 0)
                            <i class="bi bi-truck text-success"></i> Free shipping applied
                        @else
                            <i class="bi bi-truck"></i> Spend <strong>{{ OrderLabels::money($threshold - $group['subtotal']) }}</strong> more for free shipping
                        @endif
                    </span>
                    <span>Shop subtotal: <strong>{{ OrderLabels::money($group['subtotal']) }}</strong>
                        · Shipping: <strong>{{ $group['shipping'] === 0 ? 'Free' : OrderLabels::money($group['shipping']) }}</strong></span>
                </div>
            </div>
        @endforeach

        <form method="POST" action="{{ route('shop.cart.clear') }}" onsubmit="return confirm('Clear your entire cart?')">
            @csrf
            @method('DELETE')
            <button class="btn btn-link text-muted btn-sm text-decoration-none"><i class="bi bi-x-circle"></i> Clear cart</button>
        </form>
    </div>

    {{-- ============ SUMMARY ============ --}}
    <div class="col-lg-4">
        <div class="card shadow-sm summary-sticky">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Order summary</h2>

                @foreach ($summary['groups'] as $group)
                    <div class="d-flex justify-content-between small text-muted">
                        <span class="text-truncate me-2">{{ $group['shop']->name }}</span>
                        <span>{{ OrderLabels::money($group['subtotal']) }}</span>
                    </div>
                @endforeach
                <hr>
                <div class="d-flex justify-content-between mb-1"><span>Subtotal</span><span>{{ OrderLabels::money($summary['subtotal']) }}</span></div>
                <div class="d-flex justify-content-between mb-1">
                    <span>Shipping</span>
                    <span>{{ $summary['shipping'] === 0 ? 'Free' : OrderLabels::money($summary['shipping']) }}</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold">Total</span>
                    <span class="h5 fw-bold text-brand mb-0">{{ OrderLabels::money($summary['total']) }}</span>
                </div>

                @if ($summary['has_issues'])
                    <div class="alert alert-danger small py-2"><i class="bi bi-exclamation-triangle-fill"></i>
                        Some items cannot be purchased. Reduce the quantity or remove them to continue.</div>
                    <button class="btn btn-brand w-100" disabled>Proceed to checkout</button>
                @else
                    <a href="{{ route('shop.checkout.show') }}" class="btn btn-brand w-100 btn-lg">Proceed to checkout</a>
                @endif

                <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle"></i>
                    Items from each artisan are split into a separate order so they can confirm and ship it themselves.</p>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.querySelectorAll('.qty-form').forEach(function (form) {
    var input = form.querySelector('input[name=quantity]');
    var timer = null;

    function submitSoon() {
        clearTimeout(timer);
        timer = setTimeout(function () { form.submit(); }, 450);   // wait until the customer stops clicking before submitting
    }

    form.querySelectorAll('[data-step]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var next = (parseInt(input.value, 10) || 1) + parseInt(btn.dataset.step, 10);
            var min = parseInt(input.min, 10) || 1, max = parseInt(input.max, 10) || 99;
            if (next < min || next > max) { return; }
            input.value = next;
            submitSoon();
        });
    });

    input.addEventListener('change', function () {
        var v = parseInt(input.value, 10);
        var min = parseInt(input.min, 10) || 1, max = parseInt(input.max, 10) || 99;
        input.value = isNaN(v) ? min : Math.min(Math.max(v, min), max);
        submitSoon();
    });
});
</script>
@endpush
