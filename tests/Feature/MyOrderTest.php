<?php

namespace Tests\Feature;

use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMarketplaceData;
use Tests\TestCase;

/** Order history, status tracking, cancelling and status changes. Run: php artisan test --filter=MyOrderTest */
class MyOrderTest extends TestCase
{
    use RefreshDatabase, CreatesMarketplaceData;

    /** Quickly place 1 COD order (1 shop, quantity 2, stock 10). Returns [buyer, order, product]. */
    private function placeOrder(string $method = 'cod'): array
    {
        $buyer = $this->makeUser();
        $product = $this->makeProduct(price: 120000, stock: 10);
        $this->cartOf($buyer)->items()->create(['product_id' => $product->id, 'quantity' => 2]);

        $this->actingAs($buyer)->post(route('shop.checkout.place'), $this->newAddressPayload(['payment_method' => $method]));

        return [$buyer, Order::firstOrFail(), $product];
    }

    public function test_order_list_shows_only_own_orders_and_filters_by_status(): void
    {
        [$buyer, $order] = $this->placeOrder();

        $this->actingAs($buyer)->get(route('shop.orders.index'))->assertOk()->assertSee($order->order_code);

        $this->actingAs($buyer)->get(route('shop.orders.index', ['status' => 'completed']))
            ->assertOk()->assertDontSee($order->order_code);
        $this->actingAs($buyer)->get(route('shop.orders.index', ['status' => 'pending']))
            ->assertOk()->assertSee($order->order_code);

        // other users cannot see this order
        $this->actingAs($this->makeUser())->get(route('shop.orders.index'))->assertOk()->assertDontSee($order->order_code);
    }

    public function test_order_list_can_search_by_code(): void
    {
        [$buyer, $order] = $this->placeOrder();

        $this->actingAs($buyer)->get(route('shop.orders.index', ['q' => $order->order_code]))->assertSee($order->order_code);
        $this->actingAs($buyer)->get(route('shop.orders.index', ['q' => 'KHONG-TON-TAI']))->assertDontSee($order->order_code);
    }

    public function test_order_detail_shows_tracking_and_blocks_other_users(): void
    {
        [$buyer, $order] = $this->placeOrder();

        $this->actingAs($buyer)->get(route('shop.orders.show', $order))
            ->assertOk()->assertSee($order->order_code)->assertSee('Pending')->assertSee('Cancel order');

        $this->actingAs($this->makeUser())->get(route('shop.orders.show', $order))->assertForbidden();
    }

    public function test_buyer_can_cancel_pending_order_and_stock_is_restored(): void
    {
        [$buyer, $order, $product] = $this->placeOrder();
        $this->assertSame(8, $product->fresh()->stock);

        $this->actingAs($buyer)->patch(route('shop.orders.cancel', $order), ['reason' => 'Ordered the wrong product', 'detail' => 'Picked the wrong colour'])
            ->assertRedirect(route('shop.orders.show', $order))->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertStringContainsString('Ordered the wrong product', $order->cancel_reason);
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'failed']);
    }

    public function test_cancel_requires_a_valid_reason(): void
    {
        [$buyer, $order] = $this->placeOrder();

        $this->actingAs($buyer)->patch(route('shop.orders.cancel', $order), [])->assertSessionHasErrors('reason');
        $this->actingAs($buyer)->patch(route('shop.orders.cancel', $order), ['reason' => 'made-up reason'])->assertSessionHasErrors('reason');

        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_buyer_cannot_cancel_after_seller_confirmed(): void
    {
        [$buyer, $order] = $this->placeOrder();
        app(OrderService::class)->transition($order, Order::STATUS_CONFIRMED, $order->shop->user);

        $this->actingAs($buyer)->patch(route('shop.orders.cancel', $order), ['reason' => 'No longer need it'])
            ->assertSessionHas('error');

        $this->assertSame(Order::STATUS_CONFIRMED, $order->fresh()->status);
    }

    public function test_cannot_cancel_someone_elses_order(): void
    {
        [, $order] = $this->placeOrder();

        $this->actingAs($this->makeUser())->patch(route('shop.orders.cancel', $order), ['reason' => 'No longer need it'])
            ->assertForbidden();

        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_order_flow_transitions_follow_the_rules(): void
    {
        [, $order, $product] = $this->placeOrder();
        $service = app(OrderService::class);
        $seller = $order->shop->user;

        $order = $service->transition($order, Order::STATUS_CONFIRMED, $seller);
        $order = $service->transition($order, Order::STATUS_SHIPPING, $seller);
        $order = $service->transition($order, Order::STATUS_COMPLETED, $seller);

        $this->assertSame(Order::STATUS_COMPLETED, $order->status);
        $this->assertSame(Order::PAY_PAID, $order->payment_status);      // COD: delivered = cash collected
        $this->assertSame(2, $product->fresh()->sold_count);
        $this->assertSame(4, $order->histories()->count());               // pending, confirmed, shipping, completed
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'success']);
    }

    public function test_invalid_transition_is_rejected(): void
    {
        [, $order] = $this->placeOrder();

        $this->expectException(CheckoutException::class);
        app(OrderService::class)->transition($order, Order::STATUS_COMPLETED);   // pending cannot jump straight to completed
    }

    public function test_tracking_page_shows_timeline_after_updates(): void
    {
        [$buyer, $order] = $this->placeOrder();
        $service = app(OrderService::class);
        $order = $service->transition($order, Order::STATUS_CONFIRMED, $order->shop->user, 'Shop confirmed the order');
        $service->transition($order, Order::STATUS_SHIPPING, $order->shop->user, 'Handed over to the carrier');

        $this->actingAs($buyer)->get(route('shop.orders.show', $order))
            ->assertOk()->assertSee('Shop confirmed the order')->assertSee('Handed over to the carrier')
            ->assertDontSee('Cancel order');
    }

    public function test_paid_order_cancellation_is_marked_refunded(): void
    {
        config(['app.debug' => true, 'checkout.vnpay.tmn_code' => null, 'checkout.vnpay.hash_secret' => null]);
        [$buyer, $order] = $this->placeOrder('vnpay');
        $vnpay = app(\App\Services\VnpayService::class);

        $url = $vnpay->buildMockReturnUrl(route('shop.payment.vnpay.return'), $vnpay->makeTxnRef($order->checkout_code), (int) $order->total, true);
        $this->actingAs($buyer)->get($url);
        $this->assertSame(Order::PAY_PAID, $order->fresh()->payment_status);

        $this->actingAs($buyer)->patch(route('shop.orders.cancel', $order), ['reason' => 'No longer need it']);

        $this->assertSame(Order::PAY_REFUNDED, $order->fresh()->payment_status);
    }

    public function test_reorder_puts_items_back_into_cart(): void
    {
        [$buyer, $order, $product] = $this->placeOrder();
        app(OrderService::class)->transition($order, Order::STATUS_CANCELLED, $buyer, null, 'test');   // restocks, the cart is already empty

        $this->actingAs($buyer)->post(route('shop.orders.reorder', $order))->assertRedirect(route('shop.cart.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'quantity' => 2]);
    }
}
