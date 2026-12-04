@extends('layouts.app')

@section('title', 'Quản lý danh mục')

@push('styles')
<style>.bg-brand { background-color: var(--brand) !important; }</style>
@endpush

@section('content')
@include('admin._nav')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Quản lý danh mục sản phẩm</h1>
        <p class="text-muted small mb-0">Thêm, sửa và xóa danh mục (chặn xóa khi danh mục đang chứa sản phẩm).</p>
    </div>
    <a href="{{ route('admin.categories.create') }}" class="btn btn-brand">
        <i class="bi bi-plus-lg me-1"></i>Thêm danh mục
    </a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.categories.index') }}" class="row g-2">
            <div class="col-md-10">
                <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Tìm theo tên, slug hoặc mô tả...">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-brand w-100"><i class="bi bi-search me-1"></i>Tìm</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary" title="Đặt lại"><i class="bi bi-x-lg"></i></a>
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
                    <th>Tên danh mục</th>
                    <th>Slug</th>
                    <th>Danh mục cha</th>
                    <th>Sản phẩm</th>
                    <th>Hiển thị</th>
                    <th>Thứ tự</th>
                    <th class="text-end">Thao tác</th>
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
                                {{ $category->products_count }} sản phẩm
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $category->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ $category->is_active ? 'Hiển thị' : 'Ẩn' }}
                            </span>
                        </td>
                        <td class="small">{{ $category->sort_order }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary me-1">
                                <i class="bi bi-pencil me-1"></i>Sửa
                            </a>
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="d-inline"
                                  onsubmit="return confirm('Bạn có chắc muốn xóa danh mục này?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm {{ $category->products_count > 0 ? 'btn-outline-secondary' : 'btn-outline-danger' }}">
                                    <i class="bi bi-trash me-1"></i>Xóa
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">Chưa có danh mục nào.</td>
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
