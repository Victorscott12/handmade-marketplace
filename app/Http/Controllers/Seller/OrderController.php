<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Services\OrderMailService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

    public function updateStatus(Request $request, Order $order, OrderService $orders, OrderMailService $mailer): RedirectResponse
    {
        $this->authorizeOwner($request, $order);

        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(Order::TRANSITIONS[$order->status] ?? [])],
            'note'   => ['nullable', 'string', 'max:500'],
        ], [
            'status.in' => 'Cannot transition to this status.',
        ]);

        try {
            // Shared with the buyer side (TV4): handles restock, refunds, COD payment, sold_count and history.
            $updated = $orders->transition(
                $order,
                $data['status'],
                $request->user(),
                $data['note'] ?? null,
                $data['status'] === Order::STATUS_CANCELLED ? ($data['note'] ?: 'Cancelled by seller') : null,
            );
        } catch (CheckoutException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($updated->status === Order::STATUS_CANCELLED) {
            $mailer->sendOrderCancelled($updated);
        }

        return back()->with('success', 'Order status updated successfully.');
    }

    private function authorizeOwner(Request $request, Order $order): void
    {
        abort_if($order->shop_id !== $request->user()->shop->id, 403, 'You do not have permission to view this order.');
    }
}