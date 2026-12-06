@extends('layouts.app')

@section('title', 'My profile')

@section('content')
<h1 class="h4 fw-bold mb-4">My profile</h1>

<div class="row g-4">
    {{-- Personal information --}}
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">Personal information</h2>

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    @method('PATCH')

                    <div class="d-flex align-items-center gap-3 mb-4">
                        <img src="{{ $user->avatar_url }}" alt="Avatar" class="rounded-circle border" width="72" height="72" style="object-fit:cover">
                        <div class="flex-grow-1">
                            <label for="avatar" class="form-label small mb-1">Avatar (JPG, PNG, WEBP, max 2MB)</label>
                            <input id="avatar" type="file" name="avatar" accept="image/*"
                                   class="form-control form-control-sm @error('avatar') is-invalid @enderror">
                            @error('avatar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label">Full name</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="form-control @error('name') is-invalid @enderror">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" value="{{ $user->email }}" class="form-control" disabled>
                    </div>

                    <div class="mb-4">
                        <label for="phone" class="form-label">Phone number</label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}"
                               class="form-control @error('phone') is-invalid @enderror">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <button type="submit" class="btn btn-brand">Save changes</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        {{-- Change password --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">Change password</h2>

                <form method="POST" action="{{ route('profile.password') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current password</label>
                        <input id="current_password" type="password" name="current_password" autocomplete="current-password"
                               class="form-control @error('current_password') is-invalid @enderror">
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">New password</label>
                        <input id="password" type="password" name="password" autocomplete="new-password"
                               class="form-control @error('password') is-invalid @enderror">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label">Confirm new password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="form-control">
                    </div>

                    <button type="submit" class="btn btn-outline-brand">Change password</button>
                </form>
            </div>
        </div>

        {{-- Become a seller --}}
        @if ($user->isBuyer())
            <div class="card shadow-sm bg-brand-soft">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold"><i class="bi bi-shop me-1"></i> Do you make handmade goods?</h2>
                    <p class="small text-muted">Open a shop to sell your products on {{ config('app.name') }}.</p>
                    <form method="POST" action="{{ route('profile.become-seller') }}"
                          onsubmit="return confirm('Switch your account to a seller account?')">
                        @csrf
                        <button type="submit" class="btn btn-brand btn-sm">Become a seller</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
