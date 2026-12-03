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

/** TV4: thanh toán VNPay (sandbox). Gồm: chuyển sang cổng, nhận kết quả quay về, trang giả lập khi chưa có khóa. */
class PaymentController extends Controller
{
    public function __construct(private VnpayService $vnpay, private OrderService $orders)
    {
    }

    /** Bắt đầu (hoặc thanh toán lại) cho một lần checkout. */
    public function start(Request $request, string $checkoutCode): RedirectResponse
    {
        $orders = $this->payableOrders($request, $checkoutCode);

        if ($orders->isEmpty()) {
            return redirect()->route('shop.orders.index')->with('error', 'Không có đơn nào cần thanh toán VNPay trong lần đặt hàng này.');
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
                ->with('error', 'VNPay hiện chưa khả dụng.'),
        };
    }

    /** Trang cổng thanh toán GIẢ LẬP (chỉ khi chưa cấu hình khóa VNPay và APP_DEBUG=true). */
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

    /** VNPay (hoặc trang giả lập) đưa khách quay về đây kèm kết quả. LUÔN kiểm tra chữ ký trước. */
    public function vnpayReturn(Request $request): RedirectResponse
    {
        $query = $request->query();

        if (! $this->vnpay->verifyReturn($query)) {
            return redirect()->route('shop.orders.index')->with('error', 'Dữ liệu thanh toán không hợp lệ (sai chữ ký).');
        }

        $code = $this->vnpay->checkoutCodeFromTxnRef((string) ($query['vnp_TxnRef'] ?? ''));
        $user = $request->user();

        $orders = $code ? Order::where('checkout_code', $code)->where('user_id', $user->id)->get() : collect();

        if ($orders->isEmpty()) {
            return redirect()->route('shop.orders.index')->with('error', 'Không tìm thấy đơn hàng của giao dịch này.');
        }

        // Số tiền VNPay xác nhận phải khớp tổng đơn (VNPay nhân 100).
        if ((int) ($query['vnp_Amount'] ?? 0) !== (int) $orders->sum('total') * 100) {
            return redirect()->route('shop.checkout.success', $code)->with('error', 'Số tiền thanh toán không khớp với đơn hàng.');
        }

        if ($this->vnpay->isSuccess($query)) {
            $this->orders->markCheckoutPaid($code, $user->id, (string) ($query['vnp_TransactionNo'] ?? ''), $query);

            return redirect()->route('shop.checkout.success', $code)->with('success', 'Thanh toán VNPay thành công!');
        }

        $this->orders->markCheckoutPaymentFailed($code, $user->id, $query);

        return redirect()->route('shop.checkout.success', $code)
            ->with('error', $this->vnpay->describeResponseCode($query['vnp_ResponseCode'] ?? null) . ' Bạn có thể thanh toán lại bên dưới.');
    }

    /** Các đơn VNPay còn chờ thanh toán của lần checkout này (chỉ của chính người dùng). */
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
