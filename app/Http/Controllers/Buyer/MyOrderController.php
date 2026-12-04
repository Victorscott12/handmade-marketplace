<?php

namespace App\Http\Controllers\Buyer;

use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Buyer\CancelOrderRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderMailService;
use App\Services\OrderService;
use App\Services\VnpayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** TV4: the customer's order history and status tracking. */
class MyOrderController extends Controller
{
    public function __construct(
        private OrderService $orders,
        private OrderMailService $mailer,
        private CartService $cart,
        private VnpayService $vnpay,
    ) {
    }

    public function index(Request $request): View
    {
        $user   = $request->user();
        $status = $request->query('status');
        $status = array_key_exists($status, Order::STATUS_LABELS) ? $status : null;
        $keyword = trim((string) $request->query('q'));

        $orders = Order::with(['shop', 'items'])
            ->where('user_id', $user->id)
            ->status($status)
            ->when($keyword !== '', fn ($q) => $q->where('order_code', 'like', '%' . $keyword . '%'))
            ->latest('id')
            ->paginate(8)
            ->withQueryString();

        // Number of orders per status, shown on the tabs
        $counts = Order::where('user_id', $user->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('buyer.orders.index', [
            'orders'  => $orders,
            'counts'  => $counts,
            'status'  => $status,
            'keyword' => $keyword,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeOwner($request, $order);

        $order->load(['shop', 'items.product', 'payments']);

        return view('buyer.orders.show', [
            'order'     => $order,
            // History sorted oldest to newest to draw the timeline
            'histories' => $order->histories()->reorder('id')->with('changedBy')->get(),
            'vnpayMode' => $this->vnpay->mode(),
            'bank'      => config('checkout.bank'),
        ]);
    }

    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
    {
        $this->authorizeOwner($request, $order);

        try {
            $cancelled = $this->orders->cancelByBuyer($order, $request->user(), $request->finalReason());
        } catch (CheckoutException $e) {
            return redirect()->route('shop.orders.show', $order)->with('error', $e->getMessage());
        }

        $this->mailer->sendOrderCancelled($cancelled);

        return redirect()->route('shop.orders.show', $order)->with('success', 'Order cancelled.');
    }

    /** "Buy again": put the items of an old order back into the cart (skipping items no longer available). */
    public function reorder(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOwner($request, $order);

        $added = 0;
        $skipped = [];

        foreach ($order->items()->with('product.shop')->get() as $item) {
            if (! $item->product) {
                $skipped[] = $item->product_name;
                continue;
            }

            try {
                $this->cart->add($request->user(), $item->product, $item->quantity);
                $added++;
            } catch (CheckoutException $e) {
                $skipped[] = $item->product_name;
            }
        }

        $redirect = redirect()->route('shop.cart.index');

        if ($added === 0) {
            return $redirect->with('error', 'Cannot buy again: these items are out of stock or no longer sold.');
        }

        if ($skipped) {
            $redirect->with('warning', 'Some items could not be added: ' . implode(', ', $skipped) . '.');
        }

        return $redirect->with('success', "Added {$added} item(s) from order {$order->order_code} to your cart.");
    }

    private function authorizeOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 403);
    }
}
