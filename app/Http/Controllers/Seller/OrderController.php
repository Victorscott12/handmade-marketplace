<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $shop = $request->user()->shop;

        $orders = $shop->orders()
            ->with(['buyer', 'items'])
            ->status($request->status)
            ->when(is_string($request->q) ? trim($request->q) : '', fn ($q, $kw) => $q->where(fn ($w) => $w
                ->where('order_code', 'like', "%{$kw}%")
                ->orWhere('receiver_name', 'like', "%{$kw}%")
                ->orWhere('receiver_phone', 'like', "%{$kw}%")))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('seller.orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeOwner($request, $order);

        $order->load(['buyer', 'items.product', 'histories']);

        return view('seller.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOwner($request, $order);

        $data = $request->validate([
            'status' => ['required', 'string'],
            'note'   => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = $data['status'];

        if (! $order->canTransitionTo($newStatus)) {
            return back()->with('error', 'Cannot transition to this status.');
        }

        DB::transaction(function () use ($order, $newStatus, $data, $request) {
            $updates = ['status' => $newStatus];

            if ($newStatus === Order::STATUS_CANCELLED) {
                $updates['cancel_reason'] = $data['note'] ?: 'Cancelled by seller';
                foreach ($order->items()->with('product')->get() as $item) {
                    $item->product?->increment('stock', $item->quantity);
                }
            }

            if ($newStatus === Order::STATUS_COMPLETED) {
                if ($order->payment_method === Order::PAYMENT_COD) {
                    $updates['payment_status'] = Order::PAY_PAID;
                }
                foreach ($order->items()->with('product')->get() as $item) {
                    $item->product?->increment('sold_count', $item->quantity);
                }
            }

            $order->update($updates);

            $order->histories()->create([
                'status'     => $newStatus,
                'note'       => $data['note'] ?? ('Status updated to: ' . ucfirst($newStatus)),
                'changed_by' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Order status updated successfully.');
    }

    private function authorizeOwner(Request $request, Order $order): void
    {
        abort_if($order->shop_id !== $request->user()->shop->id, 403, 'You do not have permission to view this order.');
    }
}