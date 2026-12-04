@extends('layouts.app')

@section('title', 'Duyệt cửa hàng nghệ nhân')

@push('styles')
<style>.bg-brand { background-color: var(--brand) !important; }</style>
@endpush

@section('content')
@include('admin._nav', ['navPendingShops' => $statusCounts[\App\Models\Shop::STATUS_PENDING] ?? 0])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Kiểm duyệt cửa hàng nghệ nhân</h1>
        <p class="text-muted small mb-0">Duyệt yêu cầu mở cửa hàng, nhập lý do khi từ chối hoặc tạm khóa cửa hàng vi phạm.</p>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach ([
        '' => ['Tất cả', array_sum($statusCounts)],
        \App\Models\Shop::STATUS_PENDING => ['Chờ duyệt', $statusCounts[\App\Models\Shop::STATUS_PENDING] ?? 0],
        \App\Models\Shop::STATUS_APPROVED => ['Đã duyệt', $statusCounts[\App\Models\Shop::STATUS_APPROVED] ?? 0],
        \App\Models\Shop::STATUS_REJECTED => ['Đã từ chối', $statusCounts[\App\Models\Shop::STATUS_REJECTED] ?? 0],
        \App\Models\Shop::STATUS_SUSPENDED => ['Tạm khóa', $statusCounts[\App\Models\Shop::STATUS_SUSPENDED] ?? 0],
    ] as $key => [$label, $count])
        <a href="{{ route('admin.shops.index', array_filter(['status' => $key, 'q' => $search])) }}"
           class="btn btn-sm {{ $status === $key ? 'btn-brand' : 'btn-outline-secondary' }}">
            {{ $label }} <span class="badge text-bg-light ms-1">{{ $count }}</span>
        </a>
    @endforeach
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.shops.index') }}" class="row g-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="col-md-10">
                <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Tìm theo tên cửa hàng, mô tả, tên hoặc email chủ shop...">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-brand w-100"><i class="bi bi-search me-1"></i>Tìm</button>
                <a href="{{ route('admin.shops.index') }}" class="btn btn-outline-secondary" title="Xóa bộ lọc"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Cửa hàng</th>
                    <th>Chủ sở hữu</th>
                    <th>Thông tin liên hệ &amp; Câu chuyện</th>
                    <th>Sản phẩm</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Kiểm duyệt</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($shops as $shop)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $shop->name }}</div>
                            <div class="small text-muted font-monospace">{{ $shop->slug }}</div>
                            <div class="small text-muted">Đăng ký: {{ $shop->created_at?->format('d/m/Y') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $shop->user?->name ?? '—' }}</div>
                            <div class="small text-muted">{{ $shop->user?->email ?? '' }}</div>
                        </td>
                        <td style="max-width: 300px;">
                            <div class="small">{{ $shop->description ?: 'Chưa có mô tả.' }}</div>
                            @if ($shop->phone || $shop->address)
                                <div class="small text-muted mt-1">
                                    {{ $shop->phone ? 'ĐT: ' . $shop->phone : '' }}
                                    {{ $shop->address ? ' • ' . $shop->address : '' }}
                                </div>
                            @endif
                            @if ($shop->reject_reason)
                                <div class="small text-danger mt-1">
                                    <strong>Lý do:</strong> {{ $shop->reject_reason }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge text-bg-light border">{{ $shop->products_count }}</span>
                        </td>
                        <td>
                            @php
                                $badge = match ($shop->status) {
                                    \App\Models\Shop::STATUS_APPROVED => ['text-bg-success', 'Đã duyệt'],
                                    \App\Models\Shop::STATUS_REJECTED => ['text-bg-danger', 'Từ chối'],
                                    \App\Models\Shop::STATUS_SUSPENDED => ['text-bg-dark', 'Tạm khóa'],
                                    default => ['text-bg-warning', 'Chờ duyệt'],
                                };
                            @endphp
                            <span class="badge {{ $badge[0] }}">{{ $badge[1] }}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($shop->status !== \App\Models\Shop::STATUS_APPROVED)
                                <form method="POST" action="{{ route('admin.shops.status', $shop) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ \App\Models\Shop::STATUS_APPROVED }}">
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="bi bi-check-lg me-1"></i>Duyệt
                                    </button>
                                </form>
                            @endif

                            @if ($shop->status !== \App\Models\Shop::STATUS_REJECTED)
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        data-bs-toggle="modal" data-bs-target="#rejectShopModal{{ $shop->id }}">
                                    <i class="bi bi-x-lg me-1"></i>Từ chối
                                </button>
                            @endif

                            @if ($shop->status === \App\Models\Shop::STATUS_APPROVED)
                                <button type="button" class="btn btn-sm btn-outline-dark"
                                        data-bs-toggle="modal" data-bs-target="#suspendShopModal{{ $shop->id }}">
                                    <i class="bi bi-pause-circle me-1"></i>Tạm khóa
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">Không có cửa hàng nào phù hợp.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($shops->hasPages())
        <div class="card-footer bg-white">{{ $shops->links() }}</div>
    @endif
</div>

@foreach ($shops as $shop)
    @if ($shop->status !== \App\Models\Shop::STATUS_REJECTED)
        <div class="modal fade" id="rejectShopModal{{ $shop->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('admin.shops.status', $shop) }}" class="modal-content">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ \App\Models\Shop::STATUS_REJECTED }}">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Từ chối cửa hàng: {{ $shop->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label fw-semibold">Lý do từ chối <span class="text-danger">*</span></label>
                        <textarea name="reject_reason" class="form-control" rows="3" maxlength="255" required
                                  placeholder="Nhập lý do để nghệ nhân biết và chỉnh sửa hồ sơ..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-danger">Xác nhận từ chối</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($shop->status === \App\Models\Shop::STATUS_APPROVED)
        <div class="modal fade" id="suspendShopModal{{ $shop->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('admin.shops.status', $shop) }}" class="modal-content">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ \App\Models\Shop::STATUS_SUSPENDED }}">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Tạm khóa cửa hàng: {{ $shop->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label fw-semibold">Lý do tạm khóa (tùy chọn)</label>
                        <textarea name="reject_reason" class="form-control" rows="3" maxlength="255"
                                  placeholder="Ghi chú lý do tạm khóa cửa hàng..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-dark">Xác nhận tạm khóa</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach
@endsection
