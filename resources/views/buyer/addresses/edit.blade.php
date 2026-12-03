@extends('layouts.app')

@section('title', 'Sửa địa chỉ')

@push('styles')
    <link href="{{ asset('css/buyer.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <h1 class="h4 fw-bold mb-4"><i class="bi bi-pencil-square text-brand"></i> Sửa địa chỉ</h1>
        <div class="card shadow-sm">
            <div class="card-body">
                @include('buyer.addresses._form', [
                    'action' => route('shop.addresses.update', $address), 'method' => 'PUT', 'address' => $address,
                    'submitLabel' => 'Cập nhật', 'cancelUrl' => route('shop.addresses.index'),
                ])
            </div>
        </div>
    </div>
</div>
@endsection
