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

/** TV4: checkout. Choose address and payment method, split orders per shop, send the confirmation email. */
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
            return redirect()->route('shop.cart.index')->with('warning', 'Your cart is empty. Pick some handmade items first!');
        }

        if ($summary['has_issues']) {
            return redirect()->route('shop.cart.index')
                ->with('error', 'Some items in your cart can no longer be purchased. Please fix them before checking out.');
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

        // 1. Determine the delivery address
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

        // 2. Place the order (the transaction lives inside the service)
        try {
            $orders = $this->checkout->place($user, $address, $request->input('payment_method'), $request->input('note'));
        } catch (CheckoutException $e) {
            return redirect()->route('shop.cart.index')->with('error', $e->getMessage());
        }

        // 3. Save a new address to the address book if the customer wants (does not affect the created orders)
        if ($request->usesNewAddress() && $request->boolean('save_address')) {
            DB::transaction(function () use ($user, $address) {
                $isFirst = ! $user->addresses()->exists();
                $user->addresses()->create($address + ['is_default' => $isFirst]);
            });
        }

        // 4. Confirmation email (a mail failure never breaks the order)
        $this->mailer->sendOrderConfirmation($user, $orders);

        $code = $orders->first()->checkout_code;

        // 5. VNPay: redirect to the payment gateway. Otherwise: the result page.
        if ($request->input('payment_method') === Order::PAYMENT_VNPAY) {
            return redirect()->route('shop.payment.vnpay.start', $code);
        }

        return redirect()->route('shop.checkout.success', $code)
            ->with('success', 'Order placed successfully! Thank you for supporting our artisans.');
    }

    /** Result page after ordering: shows the created orders + payment instructions for the chosen method. */
    public function success(Request $request, string $checkoutCode): View
    {
        $orders = Order::with(['items', 'shop'])
            ->where('checkout_code', $checkoutCode)
            ->where('user_id', $request->user()->id)   // customers can only see their own orders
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
