{{-- Shared form for adding / editing an address. Variables: $action, $method ('POST'|'PUT'), $address (may be null), $submitLabel --}}
@php
    $val = fn (string $field, $default = '') => old($field, $address->{$field} ?? $default);
@endphp
<form method="POST" action="{{ $action }}" novalidate>
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="receiver_name">Receiver's full name <span class="text-danger">*</span></label>
            <input type="text" id="receiver_name" name="receiver_name" value="{{ $val('receiver_name', auth()->user()->name) }}"
                   class="form-control @error('receiver_name') is-invalid @enderror" maxlength="100">
            @error('receiver_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="receiver_phone">Phone number <span class="text-danger">*</span></label>
            <input type="tel" id="receiver_phone" name="receiver_phone" value="{{ $val('receiver_phone', auth()->user()->phone) }}"
                   class="form-control @error('receiver_phone') is-invalid @enderror" placeholder="0912345678">
            @error('receiver_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="province">Province / City <span class="text-danger">*</span></label>
            <input type="text" id="province" name="province" value="{{ $val('province') }}" list="province-list"
                   class="form-control @error('province') is-invalid @enderror" maxlength="100" placeholder="Choose or type a name">
            <datalist id="province-list">
                @foreach (config('checkout.provinces') as $p)
                    <option value="{{ $p }}">
                @endforeach
            </datalist>
            @error('province')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="district">District <span class="text-muted small">(if any)</span></label>
            <input type="text" id="district" name="district" value="{{ $val('district') }}"
                   class="form-control @error('district') is-invalid @enderror" maxlength="100">
            @error('district')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="ward">Ward <span class="text-danger">*</span></label>
            <input type="text" id="ward" name="ward" value="{{ $val('ward') }}"
                   class="form-control @error('ward') is-invalid @enderror" maxlength="100">
            @error('ward')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="address_line">Street address <span class="text-danger">*</span></label>
            <input type="text" id="address_line" name="address_line" value="{{ $val('address_line') }}"
                   class="form-control @error('address_line') is-invalid @enderror" maxlength="255">
            @error('address_line')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_default" id="is_default" value="1"
                       @checked(old('is_default', $address->is_default ?? false))>
                <label class="form-check-label" for="is_default">Set as default address</label>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-brand">{{ $submitLabel }}</button>
        @isset($cancelUrl)<a href="{{ $cancelUrl }}" class="btn btn-light">Cancel</a>@endisset
    </div>
</form>
