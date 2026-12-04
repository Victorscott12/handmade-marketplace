@extends('layouts.app')

@section('title', 'Chi tiết người dùng: ' . $user->name)

@push('styles')
<style>.bg-brand { background-color: var(--brand) !important; }</style>
@endpush

@section('content')
@include('admin._nav')

<div class="mb-3">
    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body text-center p-4">
                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="rounded-circle border mb-3" width="84" height="84" style="object-fit: cover;">
                <h1 class="h5 fw-bold mb-1">{{ $user->name }}</h1>
                <div class="text-muted small mb-2">{{ $user->email }}</div>
                <div class="d-flex justify-content-center gap-2 mb-3">
                    <span class="badge text-bg-secondary text-uppercase">{{ $user->role }}</span>
                    <span class="badge {{ $user->isBlocked() ? 'text-bg-danger' : 'text-bg-success' }}">
                        {{ $user->isBlocked() ? 'Đã khóa (blocked)' : 'Hoạt động (active)' }}
                    </span>
                </div>

                <ul class="list-group list-group-flush text-start small mb-3">
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Số điện thoại</span>
                        <span>{{ $user->phone ?: 'Chưa cập nhật' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Ngày tham gia</span>
                        <span>{{ $user->created_at?->format('d/m/Y H:i') }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Số đơn hàng</span>
                        <span class="fw-semibold">{{ $user->orders_count }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Số đánh giá</span>
                        <span class="fw-semibold">{{ $user->reviews_count }}</span>
                    </li>
                </ul>

                @if ($user->id !== auth()->id())
                    <form method="POST" action="{{ route('admin.users.update', $user) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $user->isBlocked() ? \App\Models\User::STATUS_ACTIVE : \App\Models\User::STATUS_BLOCKED }}">
                        <button type="submit" class="btn w-100 {{ $user->isBlocked() ? 'btn-success' : 'btn-danger' }}">
                            <i class="bi {{ $user->isBlocked() ? 'bi-unlock' : 'bi-lock' }} me-1"></i>
                            {{ $user->isBlocked() ? 'Mở khóa tài khoản' : 'Khóa tài khoản' }}
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if ($user->shop)
            <div class="card shadow-sm mt-3">
                <div class="card-header bg-white fw-bold small">Cửa hàng sở hữu</div>
                <div class="card-body small">
                    <div class="fw-bold">{{ $user->shop->name }}</div>
                    <div class="text-muted mb-2">Trạng thái: <span class="badge text-bg-light border">{{ $user->shop->status }}</span></div>
                    <a href="{{ route('admin.shops.index', ['q' => $user->shop->name]) }}" class="btn btn-sm btn-outline-brand">Quản lý cửa hàng</a>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">Đơn hàng gần đây</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Mã đơn</th>
                            <th>Cửa hàng</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Ngày đặt</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($user->orders as $order)
                            <tr>
                                <td class="font-monospace">{{ $order->order_code }}</td>
                                <td>{{ $order->shop?->name ?? '—' }}</td>
                                <td class="fw-semibold">{{ $order->total_formatted }}</td>
                                <td><span class="badge text-bg-light border">{{ $order->status_label }}</span></td>
                                <td class="small text-muted">{{ $order->created_at?->format('d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Chưa có đơn hàng nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Đánh giá đã gửi</div>
            <div class="list-group list-group-flush">
                @forelse ($user->reviews as $review)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between small mb-1">
                            <strong>{{ $review->product?->name ?? 'Sản phẩm' }}</strong>
                            <span class="text-warning">{{ str_repeat('★', $review->rating) }}</span>
                        </div>
                        <p class="small text-muted mb-0">{{ $review->comment }}</p>
                    </div>
                @empty
                    <div class="p-3 text-center text-muted small">Người dùng chưa gửi đánh giá nào.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
