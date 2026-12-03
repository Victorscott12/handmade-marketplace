@extends('layouts.app')

@section('title', 'Thanh toán')

@push('styles')
    <link href="{{ asset('css/buyer.css') }}" rel="stylesheet">
@endpush

@use('App\Support\OrderLabels')
@use('App\Models\Order')

@section('content')
@php
    // Mặc định chọn địa chỉ mặc định; chưa có địa chỉ nào thì mở sẵn form nhập mới.
    $selectedAddress = (string) old('address_id', $addresses->first()->id ?? 'new');
    $selectedPayment = old('payment_method', Order::PAYMENT_COD);
    $multiShop = $summary['groups']->count() > 1;
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h4 fw-bold mb-0"><i class="bi bi-credit-card text-brand"></i> Thanh toán</h1>
    <a href="{{ route('shop.cart.index') }}" class="btn btn-outline-brand btn-sm"><i class="bi bi-arrow-left"></i> Quay lại giỏ hàng</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill"></i> Vui lòng kiểm tra lại:</div>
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

            {{-- ============ 1. ĐỊA CHỈ ============ --}}
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 fw-bold mb-0"><span class="badge text-bg-dark rounded-circle me-1">1</span> Địa chỉ giao hàng</h2>
                        <a href="{{ route('shop.addresses.index') }}" class="small text-decoration-none">Quản lý sổ địa chỉ</a>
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
                                            <span class="badge text-bg-warning">Mặc định</span>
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
                                <i class="bi bi-plus-circle text-brand me-1"></i> <span class="fw-semibold">Giao tới địa chỉ khác</span>
                            </label>
                        </div>
                    </div>

                    {{-- Form nhập địa chỉ mới --}}
                    <div id="new-address" class="mt-3 {{ $selectedAddress === 'new' ? '' : 'd-none' }}">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="receiver_name">Họ tên người nhận <span class="text-danger">*</span></label>
                                <input type="text" id="receiver_name" name="receiver_name" value="{{ old('receiver_name', auth()->user()->name) }}"
                                       class="form-control @error('receiver_name') is-invalid @enderror" maxlength="100" autocomplete="name">
                                @error('receiver_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="receiver_phone">Số điện thoại <span class="text-danger">*</span></label>
                                <input type="tel" id="receiver_phone" name="receiver_phone" value="{{ old('receiver_phone', auth()->user()->phone) }}"
                                       class="form-control @error('receiver_phone') is-invalid @enderror" placeholder="0912345678" autocomplete="tel">
                                @error('receiver_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="province">Tỉnh/Thành phố <span class="text-danger">*</span></label>
                                <input type="text" id="province" name="province" value="{{ old('province') }}" list="province-list"
                                       class="form-control @error('province') is-invalid @enderror" placeholder="Chọn hoặc gõ tên" maxlength="100">
                                <datalist id="province-list">
                                    @foreach ($provinces as $p)
                                        <option value="{{ $p }}">
                                    @endforeach
                                </datalist>
                                @error('province')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="district">Quận/Huyện <span class="text-muted small">(nếu có)</span></label>
                                <input type="text" id="district" name="district" value="{{ old('district') }}"
                                       class="form-control @error('district') is-invalid @enderror" maxlength="100">
                                @error('district')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="ward">Phường/Xã <span class="text-danger">*</span></label>
                                <input type="text" id="ward" name="ward" value="{{ old('ward') }}"
                                       class="form-control @error('ward') is-invalid @enderror" maxlength="100">
                                @error('ward')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="address_line">Số nhà, tên đường <span class="text-danger">*</span></label>
                                <input type="text" id="address_line" name="address_line" value="{{ old('address_line') }}"
                                       class="form-control @error('address_line') is-invalid @enderror" maxlength="255">
                                @error('address_line')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="save_address" id="save_address" value="1"
                                           @checked(old('save_address', '1'))>
                                    <label class="form-check-label" for="save_address">Lưu địa chỉ này vào sổ địa chỉ</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ============ 2. THANH TOÁN ============ --}}
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3"><span class="badge text-bg-dark rounded-circle me-1">2</span> Phương thức thanh toán</h2>

                    <div class="vstack gap-2">
                        <div>
                            <input type="radio" class="btn-check" name="payment_method" id="pay-cod" value="{{ Order::PAYMENT_COD }}"
                                   @checked($selectedPayment === Order::PAYMENT_COD)>
                            <label class="choice-card d-flex align-items-center gap-3" for="pay-cod">
                                <i class="bi {{ OrderLabels::PAYMENT_ICONS[Order::PAYMENT_COD] }} choice-icon"></i>
                                <span><span class="fw-semibold d-block">Thanh toán khi nhận hàng (COD)</span>
                                    <span class="small text-muted">Trả tiền mặt cho shipper khi nhận được hàng.</span></span>
                            </label>
                        </div>
                        <div>
                            <input type="radio" class="btn-check" name="payment_method" id="pay-bank" value="{{ Order::PAYMENT_BANK_TRANSFER }}"
                                   @checked($selectedPayment === Order::PAYMENT_BANK_TRANSFER)>
                            <label class="choice-card d-flex align-items-center gap-3" for="pay-bank">
                                <i class="bi {{ OrderLabels::PAYMENT_ICONS[Order::PAYMENT_BANK_TRANSFER] }} choice-icon"></i>
                                <span><span class="fw-semibold d-block">Chuyển khoản ngân hàng</span>
                                    <span class="small text-muted">Quét mã QR sau khi đặt hàng, nội dung chuyển khoản được tạo sẵn.</span></span>
                            </label>
                        </div>
                        <div>
                            <input type="radio" class="btn-check" name="payment_method" id="pay-vnpay" value="{{ Order::PAYMENT_VNPAY }}"
                                   @checked($selectedPayment === Order::PAYMENT_VNPAY) @disabled($vnpayMode === 'off')>
                            <label class="choice-card d-flex align-items-center gap-3" for="pay-vnpay">
                                <i class="bi {{ OrderLabels::PAYMENT_ICONS[Order::PAYMENT_VNPAY] }} choice-icon"></i>
                                <span>
                                    <span class="fw-semibold d-block">Thanh toán qua VNPay
                                        @if ($vnpayMode === 'mock') <span class="badge text-bg-info ms-1">Giả lập</span> @endif
                                        @if ($vnpayMode === 'live') <span class="badge text-bg-secondary ms-1">Sandbox</span> @endif
                                    </span>
                                    <span class="small text-muted">
                                        @if ($vnpayMode === 'off')
                                            Hiện chưa khả dụng.
                                        @elseif ($vnpayMode === 'mock')
                                            Chưa cấu hình khóa VNPay, hệ thống dùng trang thanh toán giả lập để demo.
                                        @else
                                            Thẻ ATM nội địa, thẻ quốc tế, QR ngân hàng (môi trường thử nghiệm).
                                        @endif
                                    </span>
                                </span>
                            </label>
                        </div>
                    </div>
                    @error('payment_method')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                </div>
            </div>

            {{-- ============ 3. GHI CHÚ ============ --}}
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3"><span class="badge text-bg-dark rounded-circle me-1">3</span> Ghi chú cho người bán <span class="text-muted fw-normal small">(không bắt buộc)</span></h2>
                    <textarea name="note" rows="3" maxlength="500" class="form-control @error('note') is-invalid @enderror"
                              placeholder="Ví dụ: gói quà giúp mình, giao giờ hành chính...">{{ old('note') }}</textarea>
                    @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        {{-- ============ TÓM TẮT ĐƠN ============ --}}
        <div class="col-lg-5">
            <div class="card shadow-sm summary-sticky">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3">Đơn hàng của bạn</h2>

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
                                <span>Phí ship</span>
                                <span>{{ $group['shipping'] === 0 ? 'Miễn phí' : OrderLabels::money($group['shipping']) }}</span>
                            </div>
                        </div>
                        @if (! $loop->last)<hr class="my-2">@endif
                    @endforeach

                    <hr>
                    <div class="d-flex justify-content-between mb-1"><span>Tạm tính</span><span>{{ OrderLabels::money($summary['subtotal']) }}</span></div>
                    <div class="d-flex justify-content-between mb-1"><span>Phí vận chuyển</span>
                        <span>{{ $summary['shipping'] === 0 ? 'Miễn phí' : OrderLabels::money($summary['shipping']) }}</span></div>
                    <div class="d-flex justify-content-between align-items-center mt-2 mb-3">
                        <span class="fw-bold">Tổng thanh toán</span>
                        <span class="h4 fw-bold text-brand mb-0">{{ OrderLabels::money($summary['total']) }}</span>
                    </div>

                    @if ($multiShop)
                        <div class="alert alert-info small py-2"><i class="bi bi-info-circle"></i>
                            Giỏ hàng có sản phẩm của {{ $summary['groups']->count() }} nghệ nhân nên sẽ được tách thành
                            {{ $summary['groups']->count() }} đơn riêng.</div>
                    @endif

                    <button type="submit" class="btn btn-brand btn-lg w-100" id="place-btn">
                        <i class="bi bi-bag-check"></i> Đặt hàng
                    </button>
                    <p class="small text-muted text-center mt-2 mb-0">Bằng việc đặt hàng, bạn đồng ý với điều khoản của sàn.</p>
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

    // Chặn bấm 2 lần gây đặt trùng đơn
    var form = document.getElementById('checkout-form');
    var btn = document.getElementById('place-btn');
    form.addEventListener('submit', function () {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang xử lý...';
    });
})();
</script>
@endpush
