<?php

namespace App\Http\Controllers\Buyer;

use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Buyer\PlaceOrderRequest;
use App\Models\Address;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderMailService;
use App\Services\VnpayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** TV4: thanh toán. Chọn địa chỉ, phương thức thanh toán, tách đơn theo shop, gửi email xác nhận. */
class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cart,
        private CheckoutService $checkout,
        private OrderMailService $mailer,
        private VnpayService $vnpay,
    ) {
    }

    public function show(Request $request): View|RedirectResponse
    {
        $user    = $request->user();
        $summary = $this->cart->summary($user);

        if ($summary['item_count'] === 0) {
            return redirect()->route('shop.cart.index')->with('warning', 'Giỏ hàng trống, hãy chọn vài món thủ công nhé.');
        }

        if ($summary['has_issues']) {
            return redirect()->route('shop.cart.index')
                ->with('error', 'Một số sản phẩm trong giỏ không còn mua được. Vui lòng xử lý trước khi thanh toán.');
        }

        return view('buyer.checkout.show', [
            'summary'     => $summary,
            'addresses'   => $user->addresses()->orderByDesc('is_default')->latest('id')->get(),
            'vnpayMode'   => $this->vnpay->mode(),
            'bank'        => config('checkout.bank'),
            'provinces'   => config('checkout.provinces'),
        ]);
    }

    public function place(PlaceOrderRequest $request): RedirectResponse
    {
        $user = $request->user();

        // 1. Xác định địa chỉ giao hàng
        if ($request->usesNewAddress()) {
            $address = [
                'receiver_name'  => $request->input('receiver_name'),
                'receiver_phone' => $request->input('receiver_phone'),
                'province'       => $request->input('province'),
                'district'       => (string) $request->input('district'),
                'ward'           => $request->input('ward'),
                'address_line'   => $request->input('address_line'),
            ];
        } else {
            $saved = Address::where('user_id', $user->id)->findOrFail($request->integer('address_id'));
            $address = $saved->only(['receiver_name', 'receiver_phone', 'province', 'district', 'ward', 'address_line']);
        }

        // 2. Đặt hàng (transaction nằm trong service)
        try {
            $orders = $this->checkout->place($user, $address, $request->input('payment_method'), $request->input('note'));
        } catch (CheckoutException $e) {
            return redirect()->route('shop.cart.index')->with('error', $e->getMessage());
        }

        // 3. Lưu địa chỉ mới vào sổ địa chỉ nếu khách muốn (không ảnh hưởng đơn đã tạo)
        if ($request->usesNewAddress() && $request->boolean('save_address')) {
            DB::transaction(function () use ($user, $address) {
                $isFirst = ! $user->addresses()->exists();
                $user->addresses()->create($address + ['is_default' => $isFirst]);
            });
        }

        // 4. Email xác nhận (lỗi gửi mail không làm hỏng đơn)
        $this->mailer->sendOrderConfirmation($user, $orders);

        $code = $orders->first()->checkout_code;

        // 5. VNPay: chuyển sang cổng thanh toán. Còn lại: trang kết quả.
        if ($request->input('payment_method') === Order::PAYMENT_VNPAY) {
            return redirect()->route('shop.payment.vnpay.start', $code);
        }

        return redirect()->route('shop.checkout.success', $code)
            ->with('success', 'Đặt hàng thành công! Cảm ơn bạn đã ủng hộ nghệ nhân.');
    }

    /** Trang kết quả sau khi đặt: hiển thị các đơn đã tạo + hướng dẫn thanh toán theo phương thức. */
    public function success(Request $request, string $checkoutCode): View
    {
        $orders = Order::with(['items', 'shop'])
            ->where('checkout_code', $checkoutCode)
            ->where('user_id', $request->user()->id)   // chỉ xem được đơn của chính mình
            ->orderBy('id')
            ->get();

        abort_if($orders->isEmpty(), 404);

        return view('buyer.checkout.success', [
            'orders'       => $orders,
            'checkoutCode' => $checkoutCode,
            'total'        => (int) $orders->sum('total'),
            'method'       => $orders->first()->payment_method,
            'needsPayment' => $orders->contains(fn (Order $o) => $o->status !== Order::STATUS_CANCELLED
                && $o->payment_status !== Order::PAY_PAID),
            'bank'         => config('checkout.bank'),
            'vnpayMode'    => $this->vnpay->mode(),
        ]);
    }
}
