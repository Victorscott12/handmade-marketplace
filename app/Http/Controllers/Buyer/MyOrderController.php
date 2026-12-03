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

/** TV4: lịch sử đơn hàng và theo dõi trạng thái của khách. */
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

        // Số đơn theo từng trạng thái để hiện trên các tab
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
            // Lịch sử xếp từ cũ đến mới để vẽ đường thời gian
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

        return redirect()->route('shop.orders.show', $order)->with('success', 'Đã hủy đơn hàng.');
    }

    /** "Mua lại": đưa các sản phẩm của đơn cũ vào giỏ (bỏ qua món không còn bán). */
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
            return $redirect->with('error', 'Không thể mua lại: các sản phẩm đã hết hàng hoặc ngừng bán.');
        }

        if ($skipped) {
            $redirect->with('warning', 'Một số món chưa thêm được: ' . implode(', ', $skipped) . '.');
        }

        return $redirect->with('success', "Đã thêm {$added} sản phẩm từ đơn {$order->order_code} vào giỏ hàng.");
    }

    private function authorizeOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 403);
    }
}
