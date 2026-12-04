@extends('layouts.app')

@section('title', 'Address book')

@push('styles')
    <link href="{{ asset('css/buyer.css') }}" rel="stylesheet">
@endpush

@section('content')
<h1 class="h4 fw-bold mb-4"><i class="bi bi-geo-alt text-brand"></i> Delivery address book</h1>

<div class="row g-4">
    <div class="col-lg-7">
        @forelse ($addresses as $address)
            <div class="card shadow-sm mb-3 {{ $address->is_default ? 'border-warning' : '' }}">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-semibold">{{ $address->receiver_name }}
                                <span class="text-muted fw-normal">· {{ $address->receiver_phone }}</span>
                                @if ($address->is_default)<span class="badge text-bg-warning ms-1">Default</span>@endif
                            </div>
                            <div class="small text-muted">{{ \App\Services\CheckoutService::formatAddress($address->toArray()) }}</div>
                        </div>
                        <div class="d-flex flex-wrap gap-1 justify-content-end">
                            @unless ($address->is_default)
                                <form method="POST" action="{{ route('shop.addresses.default', $address) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-secondary">Set as default</button>
                                </form>
                            @endunless
                            <a href="{{ route('shop.addresses.edit', $address) }}" class="btn btn-sm btn-outline-brand">Edit</a>
                            <form method="POST" action="{{ route('shop.addresses.destroy', $address) }}"
                                  onsubmit="return confirm('Delete this address?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="card shadow-sm text-center py-4">
                <div class="card-body text-muted"><i class="bi bi-geo-alt" style="font-size: 2.5rem"></i>
                    <p class="mb-0 mt-2">You have not saved any address yet. Add one to check out faster.</p></div>
            </div>
        @endforelse
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Add a new address</h2>
                @include('buyer.addresses._form', [
                    'action' => route('shop.addresses.store'), 'method' => 'POST', 'address' => null, 'submitLabel' => 'Save address',
                ])
            </div>
        </div>
    </div>
</div>
@endsection
