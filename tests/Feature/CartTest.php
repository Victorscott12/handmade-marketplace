<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMarketplaceData;
use Tests\TestCase;

/** Cart tests (TV4). Run: php artisan test --filter=CartTest */
class CartTest extends TestCase
{
    use RefreshDatabase, CreatesMarketplaceData;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('shop.cart.index'))->assertRedirect(route('login'));
    }

    public function test_admin_cannot_access_cart(): void
    {
        $this->actingAs($this->makeUser(User::ROLE_ADMIN))->get(route('shop.cart.index'))->assertForbidden();
    }

    public function test_buyer_can_add_product_to_cart(): void
    {
        $buyer = $this->makeUser();
        $product = $this->makeProduct(stock: 5);

        $this->actingAs($buyer)->post(route('shop.cart.add'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'quantity' => 2]);
    }

    public function test_adding_same_product_accumulates_quantity(): void
    {
        $buyer = $this->makeUser();
        $product = $this->makeProduct(stock: 10);

        $this->actingAs($buyer)->post(route('shop.cart.add'), ['product_id' => $product->id, 'quantity' => 2]);
        $this->actingAs($buyer)->post(route('shop.cart.add'), ['product_id' => $product->id, 'quantity' => 3]);

        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'quantity' => 5]);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_cannot_add_more_than_stock(): void
    {
        $buyer = $this->makeUser();
        $product = $this->makeProduct(stock: 3);

        $this->actingAs($buyer)->post(route('shop.cart.add'), ['product_id' => $product->id, 'quantity' => 4])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_cannot_add_hidden_or_out_of_stock_product(): void
    {
        $buyer = $this->makeUser();
        $hidden = $this->makeProduct(status: Product::STATUS_HIDDEN);
        $soldOut = $this->makeProduct(stock: 0);

        $this->actingAs($buyer)->post(route('shop.cart.add'), ['product_id' => $hidden->id])->assertSessionHas('error');
        $this->actingAs($buyer)->post(route('shop.cart.add'), ['product_id' => $soldOut->id])->assertSessionHas('error');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_seller_cannot_buy_own_product(): void
    {
        $seller = $this->makeUser(User::ROLE_SELLER);
        $product = $this->makeProduct($this->makeShop($seller));

        $this->actingAs($seller)->post(route('shop.cart.add'), ['product_id' => $product->id])->assertSessionHas('error');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_invalid_quantity_is_rejected(): void
    {
        $buyer = $this->makeUser();
        $product = $this->makeProduct();

        $this->actingAs($buyer)->post(route('shop.cart.add'), ['product_id' => $product->id, 'quantity' => 0])
            ->assertSessionHasErrors('quantity');
        $this->actingAs($buyer)->post(route('shop.cart.add'), ['product_id' => 999999])
            ->assertSessionHasErrors('product_id');
    }

    public function test_buy_now_redirects_to_checkout(): void
    {
        $buyer = $this->makeUser();
        $product = $this->makeProduct();

        $this->actingAs($buyer)->post(route('shop.cart.add'), ['product_id' => $product->id, 'buy_now' => 1])
            ->assertRedirect(route('shop.checkout.show'));
    }

    public function test_update_quantity_and_remove_item(): void
    {
        $buyer = $this->makeUser();
        $product = $this->makeProduct(stock: 5);
        $item = $this->cartOf($buyer)->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($buyer)->patch(route('shop.cart.update', $item), ['quantity' => 4])->assertSessionHas('success');
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 4]);

        $this->actingAs($buyer)->patch(route('shop.cart.update', $item), ['quantity' => 6])->assertSessionHas('error');
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 4]);

        $this->actingAs($buyer)->delete(route('shop.cart.destroy', $item))->assertSessionHas('success');
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_cannot_touch_another_users_cart_item(): void
    {
        $owner = $this->makeUser();
        $intruder = $this->makeUser();
        $product = $this->makeProduct();
        $item = $this->cartOf($owner)->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($intruder)->patch(route('shop.cart.update', $item), ['quantity' => 2])->assertForbidden();
        $this->actingAs($intruder)->delete(route('shop.cart.destroy', $item))->assertForbidden();

        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 1]);
    }

    public function test_cart_page_groups_items_by_shop(): void
    {
        $buyer = $this->makeUser();
        $shopA = $this->makeShop();
        $shopB = $this->makeShop();
        $cart = $this->cartOf($buyer);
        $cart->items()->create(['product_id' => $this->makeProduct($shopA, 100000)->id, 'quantity' => 1]);
        $cart->items()->create(['product_id' => $this->makeProduct($shopB, 200000)->id, 'quantity' => 2]);

        $this->actingAs($buyer)->get(route('shop.cart.index'))
            ->assertOk()
            ->assertSee($shopA->name)
            ->assertSee($shopB->name)
            ->assertSee('500.000 VND');   // 100.000 + 2 x 200.000 (subtotal)
    }

    public function test_cart_page_flags_unavailable_item_and_blocks_checkout(): void
    {
        $buyer = $this->makeUser();
        $product = $this->makeProduct(stock: 5);
        $this->cartOf($buyer)->items()->create(['product_id' => $product->id, 'quantity' => 3]);
        $product->update(['stock' => 1]);   // someone else just bought some

        $this->actingAs($buyer)->get(route('shop.cart.index'))->assertOk()->assertSee('Only 1 left in stock');
        $this->actingAs($buyer)->get(route('shop.checkout.show'))->assertRedirect(route('shop.cart.index'));
    }
}
