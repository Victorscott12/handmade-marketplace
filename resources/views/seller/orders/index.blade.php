@extends('layouts.app')

@section('title', 'Order Management')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Order Management</h3>
        <a href="{{ route('seller.dashboard') }}" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Order Code</th>
                        <th>Customer</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Order Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="fw-semibold">#{{ $order->order_code ?? $order->code ?? $order->id }}</td>
                            <td>{{ $order->receiver_name ?? $order->buyer->name ?? $order->user->name ?? $order->shipping_name ?? 'Customer' }}</td>
                            <td>{{ number_format($order->total_amount ?? $order->total ?? 0, 0, ',', '.') }} VND</td>
                            <td>
                                <span class="badge bg-info text-dark text-capitalize">{{ $order->status }}</span>
                            </td>
                            <td>{{ $order->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="text-end">
                                <a href="{{ route('seller.orders.show', $order) }}" class="btn btn-sm btn-outline-primary">Details</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No orders yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if (method_exists($orders, 'links'))
        <div class="mt-3">{{ $orders->links() }}</div>
    @endif
</div>
@endsection