@extends('layouts.app')

@section('title', 'Product Management')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-0">Product Management</h1>
        <span class="text-muted small">Shop product list</span>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('seller.dashboard') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Dashboard
        </a>
        <a href="{{ route('seller.products.create') }}" class="btn btn-brand">
            <i class="bi bi-plus-lg"></i> Add Product
        </a>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td class="text-muted">#{{ $product->id }}</td>
                        <td class="fw-semibold">{{ $product->name }}</td>
                        <td>{{ $product->category->name ?? 'Uncategorized' }}</td>
                        <td class="fw-semibold">{{ number_format($product->price, 0, ',', '.') }} VND</td>
                        <td>{{ $product->stock }}</td>
                        <td>
                            @if ($product->status === 'active')
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                            @elseif ($product->status === 'pending')
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Pending</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Hidden</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('seller.products.edit', $product) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <form action="{{ route('seller.products.destroy', $product) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this product?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">No products yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $products->links() }}
</div>
@endsection