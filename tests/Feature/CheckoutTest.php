<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderMailService;
use App\Services\VnpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Concerns\CreatesMarketplaceData;
use Tests\TestCase;

/** Kiểm thử thanh toán: tách đơn theo shop, trừ kho, VNPay, email. Chạy: php artisan test --filter=CheckoutTest */
class CheckoutTest extends TestCase
{
    use RefreshDatabase, CreatesMarketplaceData;

    /** Giỏ có 2 shop: A = 150.000 (tính ship 30.000), B = 600.000 (miễn ship). */
    private function buyerWithTwoShopCart(): array
    {
        $buyer = $this->makeUser();
        $a = $this->makeProduct($this->makeShop(), price: 50000, stock: 10);
        $b = $this->makeProduct($this->makeShop(), price: 300000, stock: 4);
        $cart = $this->cartOf($buyer);
        $cart->items()->create(['product_id' => $a->id, 'quantity' => 3]);
        $cart->items()->create(['product_id' => $b->id, 'quantity' => 2]);

        return [$buyer, $a, $b];
    }

    public function test_checkout_page_requires_non_empty_cart(): void
    {
        $this->actingAs($this->makeUser())->get(route('shop.checkout.show'))->assertRedirect(route('shop.cart.index'));
    }

    public function test_checkout_page_renders(): void
    {
        [$buyer] = $this->buyerWithTwoShopCart();

        $this->actingAs($buyer)->get(route('shop.checkout.show'))
            ->assertOk()->assertSee('Địa chỉ giao hàng')->assertSee('Phương thức thanh toán');
    }

    public function test_cod_checkout_splits_orders_by_shop_and_updates_stock(): void
    {
        [$buyer, $a, $b] = $this->buyerWithTwoShopCart();

        $response = $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload(['note' => 'Gói quà giúp mình']));

        $orders = Order::orderBy('id')->get();
        $this->assertCount(2, $orders);
        $this->assertSame(1, $orders->pluck('checkout_code')->unique()->count());
        $response->assertRedirect(route('shop.checkout.success', $orders->first()->checkout_code));

        $orderA = $orders->firstWhere('shop_id', $a->shop_id);
        $orderB = $orders->firstWhere('shop_id', $b->shop_id);

        $this->assertSame(150000, $orderA->subtotal);
        $this->assertSame(30000, $orderA->shipping_fee);       // dưới ngưỡng miễn ship
        $this->assertSame(180000, $orderA->total);
        $this->assertSame(600000, $orderB->subtotal);
        $this->assertSame(0, $orderB->shipping_fee);           // từ 500.000 trở lên được miễn ship
        $this->assertSame(Order::STATUS_PENDING, $orderA->status);
        $this->assertSame(Order::PAY_UNPAID, $orderA->payment_status);
        $this->assertStringContainsString('Số 1 Nguyễn Trãi, Phường Thanh Xuân, Hà Nội', $orderA->shipping_address);
        $this->assertSame('Gói quà giúp mình', $orderA->note);

        // snapshot dòng hàng
        $this->assertDatabaseHas('order_items', ['order_id' => $orderA->id, 'product_id' => $a->id, 'price' => 50000, 'quantity' => 3, 'subtotal' => 150000]);

        // kho bị trừ, giỏ được dọn, có lịch sử + bản ghi thanh toán
        $this->assertSame(7, $a->fresh()->stock);
        $this->assertSame(2, $b->fresh()->stock);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $orderA->id, 'status' => 'pending']);
        $this->assertDatabaseHas('payments', ['order_id' => $orderB->id, 'method' => 'cod', 'amount' => 600000, 'status' => 'pending']);
    }

    public function test_checkout_rolls_back_when_stock_is_not_enough(): void
    {
        [$buyer, $a, $b] = $this->buyerWithTwoShopCart();
        $b->update(['stock' => 1]);   // giỏ đang giữ 2 cái

        $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload())
            ->assertRedirect(route('shop.cart.index'))->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $a->fresh()->stock);   // shop A không bị trừ kho dù lỗi nằm ở shop B
        $this->assertDatabaseCount('cart_items', 2);
    }

    public function test_checkout_validates_address_and_payment_method(): void
    {
        [$buyer] = $this->buyerWithTwoShopCart();

        $this->actingAs($buyer)->post(route('shop.checkout.place'), [])->assertSessionHasErrors(['address_id', 'payment_method']);
        $this->actingAs($buyer)->post(route('shop.checkout.place'), ['address_id' => 'new', 'payment_method' => 'cod'])
            ->assertSessionHasErrors(['receiver_name', 'receiver_phone', 'province', 'ward', 'address_line']);
        $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload(['receiver_phone' => 'abc']))
            ->assertSessionHasErrors('receiver_phone');
        $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload(['payment_method' => 'bitcoin']))
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_cannot_use_another_users_saved_address(): void
    {
        [$buyer] = $this->buyerWithTwoShopCart();
        $other = $this->makeUser();
        $foreign = $other->addresses()->create([
            'receiver_name' => 'Người lạ', 'receiver_phone' => '0900000000', 'province' => 'Hà Nội',
            'district' => '', 'ward' => 'X', 'address_line' => 'Y', 'is_default' => true,
        ]);

        $this->actingAs($buyer)->post(route('shop.checkout.place'), ['address_id' => $foreign->id, 'payment_method' => 'cod'])
            ->assertSessionHasErrors('address_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_can_checkout_with_saved_address_and_save_new_address(): void
    {
        [$buyer] = $this->buyerWithTwoShopCart();
        $saved = $buyer->addresses()->create([
            'receiver_name' => 'Mẹ', 'receiver_phone' => '0988888888', 'province' => 'Đà Nẵng',
            'district' => '', 'ward' => 'Hải Châu', 'address_line' => '10 Bạch Đằng', 'is_default' => true,
        ]);

        $this->actingAs($buyer)->post(route('shop.checkout.place'), ['address_id' => $saved->id, 'payment_method' => 'bank_transfer']);

        $this->assertDatabaseHas('orders', ['user_id' => $buyer->id, 'receiver_name' => 'Mẹ', 'payment_method' => 'bank_transfer']);
        $this->assertStringContainsString('10 Bạch Đằng, Hải Châu, Đà Nẵng', Order::first()->shipping_address);

        // đặt tiếp với địa chỉ mới + lưu vào sổ
        $product = $this->makeProduct();
        $this->cartOf($buyer)->items()->create(['product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload(['save_address' => 1]));
        $this->assertSame(2, $buyer->addresses()->count());
    }

    public function test_confirmation_email_is_requested_after_order(): void
    {
        [$buyer] = $this->buyerWithTwoShopCart();

        $fake = new class extends OrderMailService {
            public int $calls = 0;
            public int $orderCount = 0;

            public function sendOrderConfirmation(User $buyer, Collection $orders): bool
            {
                $this->calls++;
                $this->orderCount = $orders->count();

                return true;
            }
        };
        $this->instance(OrderMailService::class, $fake);

        $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload());

        $this->assertSame(1, $fake->calls);        // 1 email cho cả lần checkout
        $this->assertSame(2, $fake->orderCount);   // gồm 2 đơn
    }

    public function test_confirmation_email_renders_and_is_logged_when_mailer_is_log(): void
    {
        [$buyer] = $this->buyerWithTwoShopCart();
        config(['mail.default' => 'log']);

        $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload(['payment_method' => 'bank_transfer']));

        $orders = Order::with(['items', 'shop'])->get();
        $html = view('emails.order-confirmation', [
            'buyer' => $buyer, 'orders' => $orders, 'total' => $orders->sum('total'),
            'method' => 'bank_transfer', 'bank' => config('checkout.bank'),
        ])->render();

        $this->assertStringContainsString($orders->first()->checkout_code, $html);
        $this->assertStringContainsString('Thông tin chuyển khoản', $html);
    }

    public function test_success_page_is_only_visible_to_owner(): void
    {
        [$buyer] = $this->buyerWithTwoShopCart();
        $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload(['payment_method' => 'bank_transfer']));
        $code = Order::first()->checkout_code;

        $this->actingAs($buyer)->get(route('shop.checkout.success', $code))->assertOk()->assertSee($code)->assertSee('Chuyển khoản');
        $this->actingAs($this->makeUser())->get(route('shop.checkout.success', $code))->assertNotFound();
    }

    // ------------------------------------------------------------------ VNPay

    private function enableMockVnpay(): void
    {
        config(['app.debug' => true, 'checkout.vnpay.tmn_code' => null, 'checkout.vnpay.hash_secret' => null]);
    }

    public function test_vnpay_is_rejected_when_not_available(): void
    {
        [$buyer] = $this->buyerWithTwoShopCart();
        config(['app.debug' => false, 'checkout.vnpay.tmn_code' => null, 'checkout.vnpay.hash_secret' => null]);

        $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload(['payment_method' => 'vnpay']))
            ->assertSessionHasErrors('payment_method');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_vnpay_success_marks_all_orders_of_checkout_paid(): void
    {
        $this->enableMockVnpay();
        [$buyer] = $this->buyerWithTwoShopCart();

        $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload(['payment_method' => 'vnpay']))
            ->assertRedirect(route('shop.payment.vnpay.start', Order::first()->checkout_code));

        $code = Order::first()->checkout_code;
        $total = (int) Order::sum('total');
        $vnpay = app(VnpayService::class);
        $this->assertSame(VnpayService::MODE_MOCK, $vnpay->mode());

        // start -> chuyển sang trang giả lập
        $this->actingAs($buyer)->get(route('shop.payment.vnpay.start', $code))->assertRedirectContains('/payment/vnpay/mock');

        // VNPay (giả lập) trả kết quả thành công, đã ký
        $url = $vnpay->buildMockReturnUrl(route('shop.payment.vnpay.return'), $vnpay->makeTxnRef($code), $total, true);
        $this->actingAs($buyer)->get($url)->assertRedirect(route('shop.checkout.success', $code))->assertSessionHas('success');

        $this->assertSame(2, Order::where('payment_status', Order::PAY_PAID)->count());
        $this->assertDatabaseHas('payments', ['method' => 'vnpay', 'status' => 'success']);
        $this->assertDatabaseCount('payments', 2);

        // gọi lại cùng URL (F5) không tạo thêm lịch sử
        $historyCount = \App\Models\OrderStatusHistory::count();
        $this->actingAs($buyer)->get($url);
        $this->assertSame($historyCount, \App\Models\OrderStatusHistory::count());
    }

    public function test_vnpay_rejects_tampered_signature_and_wrong_amount(): void
    {
        $this->enableMockVnpay();
        [$buyer] = $this->buyerWithTwoShopCart();
        $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload(['payment_method' => 'vnpay']));
        $code = Order::first()->checkout_code;
        $total = (int) Order::sum('total');
        $vnpay = app(VnpayService::class);
        $returnUrl = route('shop.payment.vnpay.return');

        // sửa số tiền sau khi ký => sai chữ ký
        $tampered = str_replace('vnp_Amount=' . ($total * 100), 'vnp_Amount=100', $vnpay->buildMockReturnUrl($returnUrl, $vnpay->makeTxnRef($code), $total, true));
        $this->actingAs($buyer)->get($tampered)->assertRedirect(route('shop.orders.index'))->assertSessionHas('error');

        // chữ ký đúng nhưng số tiền không khớp đơn
        $wrongAmount = $vnpay->buildMockReturnUrl($returnUrl, $vnpay->makeTxnRef($code), 1000, true);
        $this->actingAs($buyer)->get($wrongAmount)->assertSessionHas('error');

        $this->assertSame(0, Order::where('payment_status', Order::PAY_PAID)->count());
    }

    public function test_vnpay_cancelled_by_customer_marks_payment_failed_and_allows_retry(): void
    {
        $this->enableMockVnpay();
        [$buyer] = $this->buyerWithTwoShopCart();
        $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload(['payment_method' => 'vnpay']));
        $code = Order::first()->checkout_code;
        $vnpay = app(VnpayService::class);

        $url = $vnpay->buildMockReturnUrl(route('shop.payment.vnpay.return'), $vnpay->makeTxnRef($code), (int) Order::sum('total'), false);
        $this->actingAs($buyer)->get($url)->assertSessionHas('error');

        $this->assertSame(2, Order::where('payment_status', Order::PAY_FAILED)->count());
        // vẫn thanh toán lại được
        $this->actingAs($buyer)->get(route('shop.payment.vnpay.start', $code))->assertRedirectContains('/payment/vnpay/mock');
    }

    public function test_cannot_pay_another_users_checkout(): void
    {
        $this->enableMockVnpay();
        [$buyer] = $this->buyerWithTwoShopCart();
        $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload(['payment_method' => 'vnpay']));
        $code = Order::first()->checkout_code;

        $this->actingAs($this->makeUser())->get(route('shop.payment.vnpay.start', $code))
            ->assertRedirect(route('shop.orders.index'))->assertSessionHas('error');
    }
}
