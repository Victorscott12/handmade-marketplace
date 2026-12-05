@extends('layouts.app')

@section('title', 'Manage categories')

@push('styles')
<style>.bg-brand { background-color: var(--brand) !important; }</style>
@endpush

@section('content')
@include('admin._nav')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Product category management</h1>
        <p class="text-muted small mb-0">Add, edit and delete categories (deletion is blocked while a category still has products).</p>
    </div>
    <a href="{{ route('admin.categories.create') }}" class="btn btn-brand">
        <i class="bi bi-plus-lg me-1"></i>Add category
    </a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.categories.index') }}" class="row g-2">
            <div class="col-md-10">
                <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Search by name, slug or description...">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-brand w-100"><i class="bi bi-search me-1"></i>Search</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Category name</th>
                    <th>Slug</th>
                    <th>Parent category</th>
                    <th>Products</th>
                    <th>Visible</th>
                    <th>Sort order</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td class="font-monospace small text-muted">#{{ $category->id }}</td>
                        <td>
                            <div class="fw-bold">{{ $category->name }}</div>
                            @if ($category->description)
                                <div class="small text-muted text-truncate" style="max-width: 260px;">{{ $category->description }}</div>
                            @endif
                        </td>
                        <td><code class="small">{{ $category->slug }}</code></td>
                        <td class="small text-muted">{{ $category->parent?->name ?? '—' }}</td>
                        <td>
                            <span class="badge {{ $category->products_count > 0 ? 'text-bg-primary' : 'text-bg-light border text-muted' }}">
                                {{ $category->products_count }} product(s)
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $category->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ $category->is_active ? 'Visible' : 'Hidden' }}
                            </span>
                        </td>
                        <td class="small">{{ $category->sort_order }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary me-1">
                                <i class="bi bi-pencil me-1"></i>Edit
                            </a>
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="d-inline"
                                  onsubmit="return confirm('Are you sure you want to delete this category?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm {{ $category->products_count > 0 ? 'btn-outline-secondary' : 'btn-outline-danger' }}">
                                    <i class="bi bi-trash me-1"></i>Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">No categories yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($categories->hasPages())
        <div class="card-footer bg-white">{{ $categories->links() }}</div>
    @endif
</div>
@endsection
