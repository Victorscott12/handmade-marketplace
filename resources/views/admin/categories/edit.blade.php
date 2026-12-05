@extends('layouts.app')

@section('title', 'Edit category: ' . $category->name)

@push('styles')
<style>.bg-brand { background-color: var(--brand) !important; }</style>
@endpush

@section('content')
@include('admin._nav')

<div class="card shadow-sm mx-auto" style="max-width: 680px;">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h1 class="h5 fw-bold mb-0">Edit category: {{ $category->name }}</h1>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
    <div class="card-body p-4">
        <form method="POST" action="{{ route('admin.categories.update', $category) }}">
            @csrf
            @method('PUT')
            @include('admin.categories._form')
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-brand">Save changes</button>
            </div>
        </form>
    </div>
</div>
@endsection
