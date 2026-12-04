<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\VnpayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** TV4: VNPay (sandbox) payment: redirect to the gateway, handle the return, mock page when no keys are configured. */
class PaymentController extends Controller
{
    public function __construct(private VnpayService $vnpay, private OrderService $orders)
    {
    }

    /** Start (or retry) payment for one checkout. */
    public function start(Request $request, string $checkoutCode): RedirectResponse
    {
        $orders = $this->payableOrders($request, $checkoutCode);

        if ($orders->isEmpty()) {
            return redirect()->route('shop.orders.index')->with('error', 'There is no order awaiting VNPay payment in this checkout.');
        }

        $amount = (int) $orders->sum('total');
        $txnRef = $this->vnpay->makeTxnRef($checkoutCode);

        return match ($this->vnpay->mode()) {
            VnpayService::MODE_LIVE => redirect()->away($this->vnpay->buildPaymentUrl(
                $txnRef,
                $amount,
                "Thanh toan don hang {$checkoutCode}",
                route('shop.payment.vnpay.return'),
                $request->ip() ?? '127.0.0.1',
            )),
            VnpayService::MODE_MOCK => redirect()->route('shop.payment.vnpay.mock', ['ref' => $txnRef]),
            default                 => redirect()->route('shop.checkout.success', $checkoutCode)
                ->with('error', 'VNPay is currently unavailable.'),
        };
    }

    /** MOCK payment gateway page (only when no VNPay keys are configured and APP_DEBUG=true). */
    public function mock(Request $request): View
    {
        abort_unless($this->vnpay->mode() === VnpayService::MODE_MOCK, 404);

        $txnRef = (string) $request->query('ref');
        $code   = $this->vnpay->checkoutCodeFromTxnRef($txnRef);
        abort_if($code === null, 404);

        $orders = $this->payableOrders($request, $code);
        abort_if($orders->isEmpty(), 404);

        $amount    = (int) $orders->sum('total');
        $returnUrl = route('shop.payment.vnpay.return');

        return view('buyer.checkout.vnpay-mock', [
            'checkoutCode' => $code,
            'amount'       => $amount,
            'successUrl'   => $this->vnpay->buildMockReturnUrl($returnUrl, $txnRef, $amount, true),
            'cancelUrl'    => $this->vnpay->buildMockReturnUrl($returnUrl, $txnRef, $amount, false),
        ]);
    }

    /** VNPay (or the mock page) sends the customer back here with the result. ALWAYS verify the signature first. */
    public function vnpayReturn(Request $request): RedirectResponse
    {
        $query = $request->query();

        if (! $this->vnpay->verifyReturn($query)) {
            return redirect()->route('shop.orders.index')->with('error', 'Invalid payment data (signature mismatch).');
        }

        $code = $this->vnpay->checkoutCodeFromTxnRef((string) ($query['vnp_TxnRef'] ?? ''));
        $user = $request->user();

        $orders = $code ? Order::where('checkout_code', $code)->where('user_id', $user->id)->get() : collect();

        if ($orders->isEmpty()) {
            return redirect()->route('shop.orders.index')->with('error', 'No order found for this transaction.');
        }

        // The amount confirmed by VNPay must match the order total (VNPay multiplies by 100).
        if ((int) ($query['vnp_Amount'] ?? 0) !== (int) $orders->sum('total') * 100) {
            return redirect()->route('shop.checkout.success', $code)->with('error', 'The paid amount does not match the order.');
        }

        if ($this->vnpay->isSuccess($query)) {
            $this->orders->markCheckoutPaid($code, $user->id, (string) ($query['vnp_TransactionNo'] ?? ''), $query);

            return redirect()->route('shop.checkout.success', $code)->with('success', 'VNPay payment successful!');
        }

        $this->orders->markCheckoutPaymentFailed($code, $user->id, $query);

        return redirect()->route('shop.checkout.success', $code)
            ->with('error', $this->vnpay->describeResponseCode($query['vnp_ResponseCode'] ?? null) . ' You can retry the payment below.');
    }

    /** VNPay orders of this checkout still awaiting payment (only the current user's). */
    private function payableOrders(Request $request, string $checkoutCode): Collection
    {
        return Order::where('checkout_code', $checkoutCode)
            ->where('user_id', $request->user()->id)
            ->where('payment_method', Order::PAYMENT_VNPAY)
            ->where('status', Order::STATUS_PENDING)
            ->whereIn('payment_status', [Order::PAY_UNPAID, Order::PAY_FAILED])
            ->get();
    }
}
