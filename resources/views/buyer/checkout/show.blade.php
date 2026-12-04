@extends('layouts.app')

@section('title', 'Checkout')

@push('styles')
    <link href="{{ asset('css/buyer.css') }}" rel="stylesheet">
@endpush

@use('App\Support\OrderLabels')
@use('App\Models\Order')

@section('content')
@php
    // Preselect the default address; if there are none, open the new-address form.
    $selectedAddress = (string) old('address_id', $addresses->first()->id ?? 'new');
    $selectedPayment = old('payment_method', Order::PAYMENT_COD);
    $multiShop = $summary['groups']->count() > 1;
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h4 fw-bold mb-0"><i class="bi bi-credit-card text-brand"></i> Checkout</h1>
    <a href="{{ route('shop.cart.index') }}" class="btn btn-outline-brand btn-sm"><i class="bi bi-arrow-left"></i> Back to cart</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill"></i> Please check the following:</div>
        <ul class="mb-0 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('shop.checkout.place') }}" id="checkout-form" novalidate>
    @csrf
    <div class="row g-4">
        <div class="col-lg-7">

            {{-- ============ 1. ADDRESS ============ --}}
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 fw-bold mb-0"><span class="badge text-bg-dark rounded-circle me-1">1</span> Delivery address</h2>
                        <a href="{{ route('shop.addresses.index') }}" class="small text-decoration-none">Manage address book</a>
                    </div>

                    <div class="vstack gap-2">
                        @foreach ($addresses as $address)
                            <div>
                                <input type="radio" class="btn-check address-radio" name="address_id" id="addr-{{ $address->id }}"
                                       value="{{ $address->id }}" @checked($selectedAddress === (string) $address->id)>
                                <label class="choice-card" for="addr-{{ $address->id }}">
                                    <div class="d-flex justify-content-between">
                                        <span class="fw-semibold">{{ $address->receiver_name }}
                                            <span class="text-muted fw-normal">· {{ $address->receiver_phone }}</span></span>
                                        @if ($address->is_default)
                                            <span class="badge text-bg-warning">Default</span>
                                        @endif
                                    </div>
                                    <div class="small text-muted">{{ \App\Services\CheckoutService::formatAddress($address->toArray()) }}</div>
                                </label>
                            </div>
                        @endforeach

                        <div>
                            <input type="radio" class="btn-check address-radio" name="address_id" id="addr-new" value="new"
                                   @checked($selectedAddress === 'new')>
                            <label class="choice-card" for="addr-new">
                                <i class="bi bi-plus-circle text-brand me-1"></i> <span class="fw-semibold">Deliver to a different address</span>
                            </label>
                        </div>
                    </div>

                    {{-- New address form --}}
                    <div id="new-address" class="mt-3 {{ $selectedAddress === 'new' ? '' : 'd-none' }}">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="receiver_name">Receiver's full name <span class="text-danger">*</span></label>
                                <input type="text" id="receiver_name" name="receiver_name" value="{{ old('receiver_name', auth()->user()->name) }}"
                                       class="form-control @error('receiver_name') is-invalid @enderror" maxlength="100" autocomplete="name">
                                @error('receiver_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="receiver_phone">Phone number <span class="text-danger">*</span></label>
                                <input type="tel" id="receiver_phone" name="receiver_phone" value="{{ old('receiver_phone', auth()->user()->phone) }}"
                                       class="form-control @error('receiver_phone') is-invalid @enderror" placeholder="0912345678" autocomplete="tel">
                                @error('receiver_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="province">Province / City <span class="text-danger">*</span></label>
                                <input type="text" id="province" name="province" value="{{ old('province') }}" list="province-list"
                                       class="form-control @error('province') is-invalid @enderror" placeholder="Choose or type a name" maxlength="100">
                                <datalist id="province-list">
                                    @foreach ($provinces as $p)
                                        <option value="{{ $p }}">
                                    @endforeach
                                </datalist>
                                @error('province')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="district">District <span class="text-muted small">(if any)</span></label>
                                <input type="text" id="district" name="district" value="{{ old('district') }}"
                                       class="form-control @error('district') is-invalid @enderror" maxlength="100">
                                @error('district')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="ward">Ward <span class="text-danger">*</span></label>
                                <input type="text" id="ward" name="ward" value="{{ old('ward') }}"
                                       class="form-control @error('ward') is-invalid @enderror" maxlength="100">
                                @error('ward')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="address_line">Street address <span class="text-danger">*</span></label>
                                <input type="text" id="address_line" name="address_line" value="{{ old('address_line') }}"
                                       class="form-control @error('address_line') is-invalid @enderror" maxlength="255">
                                @error('address_line')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="save_address" id="save_address" value="1"
                                           @checked(old('save_address', '1'))>
                                    <label class="form-check-label" for="save_address">Save this address to my address book</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ============ 2. PAYMENT ============ --}}
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3"><span class="badge text-bg-dark rounded-circle me-1">2</span> Payment method</h2>

                    <div class="vstack gap-2">
                        <div>
                            <input type="radio" class="btn-check" name="payment_method" id="pay-cod" value="{{ Order::PAYMENT_COD }}"
                                   @checked($selectedPayment === Order::PAYMENT_COD)>
                            <label class="choice-card d-flex align-items-center gap-3" for="pay-cod">
                                <i class="bi {{ OrderLabels::PAYMENT_ICONS[Order::PAYMENT_COD] }} choice-icon"></i>
                                <span><span class="fw-semibold d-block">Cash on delivery (COD)</span>
                                    <span class="small text-muted">Pay the courier in cash when the parcel arrives.</span></span>
                            </label>
                        </div>
                        <div>
                            <input type="radio" class="btn-check" name="payment_method" id="pay-bank" value="{{ Order::PAYMENT_BANK_TRANSFER }}"
                                   @checked($selectedPayment === Order::PAYMENT_BANK_TRANSFER)>
                            <label class="choice-card d-flex align-items-center gap-3" for="pay-bank">
                                <i class="bi {{ OrderLabels::PAYMENT_ICONS[Order::PAYMENT_BANK_TRANSFER] }} choice-icon"></i>
                                <span><span class="fw-semibold d-block">Bank transfer</span>
                                    <span class="small text-muted">Scan the QR code after ordering; the transfer note is prepared for you.</span></span>
                            </label>
                        </div>
                        <div>
                            <input type="radio" class="btn-check" name="payment_method" id="pay-vnpay" value="{{ Order::PAYMENT_VNPAY }}"
                                   @checked($selectedPayment === Order::PAYMENT_VNPAY) @disabled($vnpayMode === 'off')>
                            <label class="choice-card d-flex align-items-center gap-3" for="pay-vnpay">
                                <i class="bi {{ OrderLabels::PAYMENT_ICONS[Order::PAYMENT_VNPAY] }} choice-icon"></i>
                                <span>
                                    <span class="fw-semibold d-block">Pay with VNPay
                                        @if ($vnpayMode === 'mock') <span class="badge text-bg-info ms-1">Mock</span> @endif
                                        @if ($vnpayMode === 'live') <span class="badge text-bg-secondary ms-1">Sandbox</span> @endif
                                    </span>
                                    <span class="small text-muted">
                                        @if ($vnpayMode === 'off')
                                            Currently unavailable.
                                        @elseif ($vnpayMode === 'mock')
                                            No VNPay keys configured, so a mock payment page is used for demos.
                                        @else
                                            Domestic ATM cards, international cards, bank QR (test environment).
                                        @endif
                                    </span>
                                </span>
                            </label>
                        </div>
                    </div>
                    @error('payment_method')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                </div>
            </div>

            {{-- ============ 3. NOTE ============ --}}
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3"><span class="badge text-bg-dark rounded-circle me-1">3</span> Note for the seller <span class="text-muted fw-normal small">(optional)</span></h2>
                    <textarea name="note" rows="3" maxlength="500" class="form-control @error('note') is-invalid @enderror"
                              placeholder="e.g. please gift-wrap it, deliver during office hours...">{{ old('note') }}</textarea>
                    @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        {{-- ============ ORDER SUMMARY ============ --}}
        <div class="col-lg-5">
            <div class="card shadow-sm summary-sticky">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3">Your order</h2>

                    @foreach ($summary['groups'] as $group)
                        <div class="mb-3">
                            <div class="small fw-semibold mb-2"><i class="bi bi-shop text-brand"></i> {{ $group['shop']->name }}</div>
                            @foreach ($group['items'] as $item)
                                <div class="d-flex gap-2 mb-2">
                                    <img src="{{ $item->product->image_url }}" alt="" class="order-thumb">
                                    <div class="flex-grow-1 small">
                                        <div class="text-truncate" style="max-width: 220px">{{ $item->product->name }}</div>
                                        <div class="text-muted">{{ $item->quantity }} × {{ $item->product->price_formatted }}</div>
                                    </div>
                                    <div class="small fw-semibold">{{ OrderLabels::money($item->subtotal) }}</div>
                                </div>
                            @endforeach
                            <div class="d-flex justify-content-between small text-muted">
                                <span>Shipping</span>
                                <span>{{ $group['shipping'] === 0 ? 'Free' : OrderLabels::money($group['shipping']) }}</span>
                            </div>
                        </div>
                        @if (! $loop->last)<hr class="my-2">@endif
                    @endforeach

                    <hr>
                    <div class="d-flex justify-content-between mb-1"><span>Subtotal</span><span>{{ OrderLabels::money($summary['subtotal']) }}</span></div>
                    <div class="d-flex justify-content-between mb-1"><span>Shipping</span>
                        <span>{{ $summary['shipping'] === 0 ? 'Free' : OrderLabels::money($summary['shipping']) }}</span></div>
                    <div class="d-flex justify-content-between align-items-center mt-2 mb-3">
                        <span class="fw-bold">Total to pay</span>
                        <span class="h4 fw-bold text-brand mb-0">{{ OrderLabels::money($summary['total']) }}</span>
                    </div>

                    @if ($multiShop)
                        <div class="alert alert-info small py-2"><i class="bi bi-info-circle"></i>
                            Your cart contains items from {{ $summary['groups']->count() }} artisans, so it will be split into
                            {{ $summary['groups']->count() }} separate orders.</div>
                    @endif

                    <button type="submit" class="btn btn-brand btn-lg w-100" id="place-btn">
                        <i class="bi bi-bag-check"></i> Place order
                    </button>
                    <p class="small text-muted text-center mt-2 mb-0">By placing your order you agree to the marketplace terms.</p>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var panel = document.getElementById('new-address');
    var radios = document.querySelectorAll('.address-radio');

    function toggle() {
        var chosen = document.querySelector('.address-radio:checked');
        panel.classList.toggle('d-none', !(chosen && chosen.value === 'new'));
    }
    radios.forEach(function (r) { r.addEventListener('change', toggle); });
    toggle();

    // Prevent double clicks that would create duplicate orders
    var form = document.getElementById('checkout-form');
    var btn = document.getElementById('place-btn');
    form.addEventListener('submit', function () {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
    });
})();
</script>
@endpush
