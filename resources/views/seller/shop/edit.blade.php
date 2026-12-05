@extends('layouts.app')

@section('title', 'Shop Profile')

@section('content')
<div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Shop Profile</h3>
        <a href="{{ route('seller.dashboard') }}" class="btn btn-secondary">Back to Dashboard</a>
    </div>


    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('seller.shop.update') }}" method="POST" enctype="multipart/form-data" class="card p-4">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label class="form-label">Shop Name *</label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $shop->name ?? '') }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Shop Description</label>
            <textarea name="description" rows="4" class="form-control">{{ old('description', $shop->description ?? '') }}</textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Artisan Story</label>
            <textarea name="story" rows="5" class="form-control" placeholder="How did you start your craft? What makes your products special?">{{ old('story', $shop->story ?? '') }}</textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Address</label>
            <input type="text" name="address" class="form-control" value="{{ old('address', $shop->address ?? '') }}">
        </div>

        <div class="mb-3">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="{{ old('phone', $shop->phone ?? '') }}">
        </div>

        <div class="mb-3">
            <label class="form-label">Shop Logo (optional)</label>
            @if (!empty($shop->logo))
                <div class="mb-2">
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($shop->logo) }}" alt="Shop Logo" class="img-thumbnail" style="width: 90px; height: 90px; object-fit: cover;">
                </div>
            @endif
            <input type="file" name="logo" class="form-control" accept="image/*">
        </div>

        <div class="mb-3">
            <label class="form-label">Shop Banner (optional)</label>
            @if (!empty($shop->banner))
                <div class="mb-2">
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($shop->banner) }}" alt="Shop Banner" class="img-thumbnail w-100" style="max-height: 160px; object-fit: cover;">
                </div>
            @endif
            <input type="file" name="banner" class="form-control" accept="image/*">
        </div>

        <button type="submit" class="btn btn-brand">Save Changes</button>
    </form>
</div>
@endsection