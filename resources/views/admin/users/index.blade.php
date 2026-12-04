@extends('layouts.app')

@section('title', 'Quản lý người dùng')

@push('styles')
<style>.bg-brand { background-color: var(--brand) !important; }</style>
@endpush

@section('content')
@include('admin._nav')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Quản lý tài khoản người dùng</h1>
        <p class="text-muted small mb-0">Tìm kiếm, lọc theo vai trò và khóa/mở khóa tài khoản vi phạm (status = blocked).</p>
    </div>
    <span class="badge text-bg-light border px-3 py-2">Tổng kết quả: {{ $users->total() }}</span>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Tìm theo tên hoặc email...">
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select">
                    <option value="">Tất cả vai trò</option>
                    <option value="{{ \App\Models\User::ROLE_BUYER }}" @selected($role === \App\Models\User::ROLE_BUYER)>Người mua (Buyer)</option>
                    <option value="{{ \App\Models\User::ROLE_SELLER }}" @selected($role === \App\Models\User::ROLE_SELLER)>Người bán (Seller)</option>
                    <option value="{{ \App\Models\User::ROLE_ADMIN }}" @selected($role === \App\Models\User::ROLE_ADMIN)>Quản trị (Admin)</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">Tất cả trạng thái</option>
                    <option value="{{ \App\Models\User::STATUS_ACTIVE }}" @selected($status === \App\Models\User::STATUS_ACTIVE)>Hoạt động</option>
                    <option value="{{ \App\Models\User::STATUS_BLOCKED }}" @selected($status === \App\Models\User::STATUS_BLOCKED)>Đã khóa</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-brand w-100"><i class="bi bi-funnel me-1"></i>Lọc</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary" title="Xóa bộ lọc"><i class="bi bi-x-lg"></i></a>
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
                    <th>Người dùng</th>
                    <th>Email</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th>Hoạt động</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $userItem)
                    <tr>
                        <td class="font-monospace small text-muted">#{{ $userItem->id }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ $userItem->avatar_url }}" alt="{{ $userItem->name }}" class="rounded-circle border" width="36" height="36" style="object-fit: cover;">
                                <div>
                                    <a href="{{ route('admin.users.show', $userItem) }}" class="fw-semibold text-decoration-none text-dark">
                                        {{ $userItem->name }}
                                    </a>
                                    @if ($userItem->id === auth()->id())
                                        <span class="badge text-bg-primary ms-1">Bạn</span>
                                    @endif
                                    @if ($userItem->shop)
                                        <div class="small text-muted">Shop: {{ $userItem->shop->name }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="small">{{ $userItem->email }}</td>
                        <td>
                            @php
                                $roleClass = match ($userItem->role) {
                                    \App\Models\User::ROLE_ADMIN => 'text-bg-danger',
                                    \App\Models\User::ROLE_SELLER => 'text-bg-success',
                                    default => 'text-bg-primary',
                                };
                            @endphp
                            <span class="badge {{ $roleClass }} text-uppercase">{{ $userItem->role }}</span>
                        </td>
                        <td>
                            @if ($userItem->isBlocked())
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                    <i class="bi bi-lock-fill me-1"></i>Đã khóa
                                </span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-check-circle-fill me-1"></i>Hoạt động
                                </span>
                            @endif
                        </td>
                        <td class="small text-muted">
                            {{ $userItem->orders_count }} đơn &bull; {{ $userItem->reviews_count }} đánh giá
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.users.show', $userItem) }}" class="btn btn-sm btn-outline-secondary me-1">
                                <i class="bi bi-eye"></i>
                            </a>

                            @if ($userItem->id === auth()->id())
                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Không thể tự khóa tài khoản của bạn">
                                    <i class="bi bi-shield-lock"></i> Tài khoản hiện tại
                                </button>
                            @else
                                <form method="POST" action="{{ route('admin.users.update', $userItem) }}" class="d-inline"
                                      onsubmit="return confirm('Xác nhận thay đổi trạng thái tài khoản này?');">
                                    @csrf
                                    @method('PATCH')
                                    @if ($userItem->isBlocked())
                                        <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_ACTIVE }}">
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-unlock me-1"></i>Mở khóa
                                        </button>
                                    @else
                                        <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_BLOCKED }}">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-lock me-1"></i>Khóa
                                        </button>
                                    @endif
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">Không tìm thấy người dùng phù hợp.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())
        <div class="card-footer bg-white">{{ $users->links() }}</div>
    @endif
</div>
@endsection
