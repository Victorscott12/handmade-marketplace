@extends('layouts.app')

@section('title', 'Order Details')

@section('content')
<div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Order Details #{{ $order->order_code ?? $order->code ?? $order->id }}</h3>
        <a href="{{ route('seller.orders.index') }}" class="btn btn-secondary">Back</a>
    </div>



    <div class="row g-4">
        <div class="col-md-8">
            <div class="card p-3">
                <h5 class="mb-3">Order Items</h5>
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Unit Price</th>
                            <th>Qty</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items ?? [] as $item)
                            <tr>
                                <td>{{ $item->product->name ?? $item->product_name ?? 'Product' }}</td>
                                <td>{{ number_format($item->price, 0, ',', '.') }} VND</td>
                                <td>{{ $item->quantity }}</td>
                                <td class="text-end">{{ number_format($item->price * $item->quantity, 0, ',', '.') }} VND</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card p-3 mb-3">
                <h5>Shipping Information</h5>
                <p class="mb-1"><strong>Recipient:</strong> {{ $order->receiver_name ?? $order->shipping_name ?? $order->buyer->name ?? $order->user->name ?? 'N/A' }}</p>
                <p class="mb-1"><strong>Phone:</strong> {{ $order->receiver_phone ?? $order->shipping_phone ?? 'N/A' }}</p>
                <p class="mb-0"><strong>Address:</strong> {{ $order->receiver_address ?? $order->shipping_address ?? 'N/A' }}</p>
            </div>

            <div class="card p-3">
                <h5>Update Status</h5>
                <form action="{{ route('seller.orders.status', $order) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        @php($nextStatuses = \App\Models\Order::TRANSITIONS[$order->status] ?? [])
                        <select name="status" class="form-select" @disabled(empty($nextStatuses))>
                            @forelse ($nextStatuses as $key)
                                <option value="{{ $key }}">{{ ucfirst($key) }}</option>
                            @empty
                                <option>No further status changes</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="mb-3">
                        <input type="text" name="note" class="form-control" maxlength="500" placeholder="Note (e.g. cancel reason, tracking code)">
                    </div>
                    <button type="submit" class="btn btn-brand w-100" @disabled(empty($nextStatuses))>Save Status</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection