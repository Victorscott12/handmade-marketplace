@extends('layouts.app')

@section('title', 'Create account')

@section('content')
<div class="card shadow-sm auth-card">
    <div class="card-body p-4 p-md-5">
        <h1 class="h4 fw-bold mb-1">Create account</h1>
        <p class="text-muted mb-4">Shop for handmade goods, or open your own shop.</p>

        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf

            {{-- Choose account type --}}
            <div class="row g-2 mb-4 account-type">
                <div class="col-6">
                    <input type="radio" class="btn-check" name="account_type" id="type_buyer" value="buyer"
                           @checked(old('account_type', 'buyer') === 'buyer')>
                    <label class="card h-100 p-3 text-center" for="type_buyer">
                        <i class="bi bi-bag-heart fs-3"></i>
                        <span class="fw-semibold">I want to buy</span>
                    </label>
                </div>
                <div class="col-6">
                    <input type="radio" class="btn-check" name="account_type" id="type_seller" value="seller"
                           @checked(old('account_type') === 'seller')>
                    <label class="card h-100 p-3 text-center" for="type_seller">
                        <i class="bi bi-shop fs-3"></i>
                        <span class="fw-semibold">I want to sell</span>
                    </label>
                </div>
                @error('account_type')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="name" class="form-label">Full name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                       class="form-control @error('name') is-invalid @enderror">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                       class="form-control @error('email') is-invalid @enderror">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="phone" class="form-label">Phone number <span class="text-muted small">(optional)</span></label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel"
                       class="form-control @error('phone') is-invalid @enderror">
                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input id="password" type="password" name="password" required autocomplete="new-password"
                       class="form-control @error('password') is-invalid @enderror">
                <div class="form-text">At least 8 characters.</div>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-4">
                <label for="password_confirmation" class="form-label">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                       class="form-control">
            </div>

            <button type="submit" class="btn btn-brand w-100 py-2">Create account</button>
        </form>

        <p class="text-center mt-4 mb-0 small">
            Already have an account? <a href="{{ route('login') }}">Sign in</a>
        </p>
    </div>
</div>
@endsection
