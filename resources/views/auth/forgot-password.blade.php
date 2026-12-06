@extends('layouts.app')

@section('title', 'Forgot password')

@section('content')
<div class="card shadow-sm auth-card">
    <div class="card-body p-4 p-md-5">
        <h1 class="h4 fw-bold mb-1">Forgot password</h1>
        <p class="text-muted mb-4">Enter your account email and we'll send you a password reset link.</p>

        <form method="POST" action="{{ route('password.email') }}" novalidate>
            @csrf
            <div class="mb-4">
                <label for="email" class="form-label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="form-control @error('email') is-invalid @enderror">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <button type="submit" class="btn btn-brand w-100 py-2">Send reset link</button>
        </form>

        @if (config('mail.default') === 'log')
            <div class="alert alert-light border small mt-4 mb-0">
                Test mode: emails are not actually sent but written to
                <code>storage/logs/laravel.log</code>. Open that file to get the link.
            </div>
        @endif

        <p class="text-center mt-4 mb-0 small"><a href="{{ route('login') }}">Back to sign in</a></p>
    </div>
</div>
@endsection
