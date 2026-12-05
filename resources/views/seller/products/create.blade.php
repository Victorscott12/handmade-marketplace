@extends('layouts.app')

@section('title', 'Add New Product')

@section('content')
<div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Add New Product</h3>
        <a href="{{ route('seller.products.index') }}" class="btn btn-secondary">Back</a>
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

    <form action="{{ route('seller.products.store') }}" method="POST" enctype="multipart/form-data" class="card p-4">
        @csrf
        <div class="mb-3">
            <label class="form-label">Product Name *</label>
            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
        </div>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label">Category *</label>
                <select name="category_id" class="form-select" required>
                    <option value="">-- Select Category --</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Price (VND) *</label>
                <input type="number" name="price" class="form-control" value="{{ old('price') }}" min="1000" required>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Stock *</label>
                <input type="number" name="stock" class="form-control" value="{{ old('stock', 1) }}" min="0" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Product Description</label>
            <textarea name="description" rows="4" class="form-control">{{ old('description') }}</textarea>
        </div>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label">Material</label>
                <input type="text" name="material" class="form-control" value="{{ old('material') }}" placeholder="e.g. Glazed ceramic">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Dimensions</label>
                <input type="text" name="dimensions" class="form-control" value="{{ old('dimensions') }}" placeholder="e.g. 25 x 15 cm">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Processing Time (days)</label>
                <input type="number" name="processing_days" class="form-control" value="{{ old('processing_days', 3) }}" min="1" max="60">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Product Images (multiple selection supported) *</label>
            <input type="file" name="images[]" class="form-control" multiple accept=".jpg,.jpeg,.png,.webp" required>
        </div>

        <button type="submit" class="btn btn-brand">Save Product</button>
    </form>
</div>
@endsection