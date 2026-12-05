<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReviewSystemTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = User::ROLE_BUYER): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'status' => User::STATUS_ACTIVE])->save();

        return $user;
    }

    private function createPublicProduct(User $seller, string $shopStatus = Shop::STATUS_APPROVED, string $productStatus = Product::STATUS_ACTIVE): Product
    {
        $shop = new Shop([
            'user_id' => $seller->id,
            'name' => 'Pottery Workshop '.Str::random(4),
            'slug' => 'pottery-workshop-'.Str::random(6),
        ]);
        $shop->forceFill(['status' => $shopStatus])->save();

        $category = Category::create([
            'name' => 'Ceramics '.Str::random(4),
            'slug' => 'ceramics-'.Str::random(6),
        ]);

        $product = new Product([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => 'Terracotta teapot',
            'slug' => 'terracotta-teapot-'.Str::random(5),
            'description' => 'Fully hand-shaped',
            'price' => 350000,
            'stock' => 15,
        ]);
        $product->forceFill(['status' => $productStatus])->save();

        return $product;
    }

    private function createOrderWithItem(User $buyer, Product $product, string $orderStatus): OrderItem
    {
        $order = Order::create([
            'order_code' => 'HM-'.Str::upper(Str::random(8)),
            'checkout_code' => 'CO-'.Str::upper(Str::random(8)),
            'user_id' => $buyer->id,
            'shop_id' => $product->shop_id,
            'receiver_name' => $buyer->name,
            'receiver_phone' => '0901234567',
            'shipping_address' => 'Hà Nội',
            'subtotal' => $product->price,
            'shipping_fee' => 0,
            'total' => $product->price,
            'payment_method' => Order::PAYMENT_COD,
            'payment_status' => $orderStatus === Order::STATUS_COMPLETED ? Order::PAY_PAID : Order::PAY_UNPAID,
            'status' => $orderStatus,
        ]);

        return OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => $product->price,
            'quantity' => 1,
            'subtotal' => $product->price,
        ]);
    }

    public function test_public_reviews_page_loads_for_active_product_and_404_for_pending(): void
    {
        $seller = $this->createUser(User::ROLE_SELLER);
        $activeProduct = $this->createPublicProduct($seller, Shop::STATUS_APPROVED, Product::STATUS_ACTIVE);

        $seller2 = $this->createUser(User::ROLE_SELLER);
        $pendingProduct = $this->createPublicProduct($seller2, Shop::STATUS_APPROVED, Product::STATUS_PENDING);

        $this->get(route('products.reviews', $activeProduct))
            ->assertOk()
            ->assertSee($activeProduct->name);

        $this->get(route('products.reviews', $pendingProduct))
            ->assertNotFound();
    }

    public function test_guest_is_redirected_to_login_when_posting_review(): void
    {
        $seller = $this->createUser(User::ROLE_SELLER);
        $product = $this->createPublicProduct($seller);

        $this->post(route('shop.reviews.store', $product), [
            'rating' => 5,
            'comment' => 'Great quality product!',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_buyer_without_completed_order_cannot_submit_review(): void
    {
        $seller = $this->createUser(User::ROLE_SELLER);
        $product = $this->createPublicProduct($seller);
        $buyer = $this->createUser(User::ROLE_BUYER);

        // Has never purchased the product
        $this->actingAs($buyer)
            ->post(route('shop.reviews.store', $product), [
                'rating' => 5,
                'comment' => 'Have not bought it but want to try reviewing.',
            ])
            ->assertForbidden();

        // Orders in non-completed statuses
        foreach ([Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_SHIPPING, Order::STATUS_CANCELLED] as $status) {
            $orderItem = $this->createOrderWithItem($buyer, $product, $status);

            $this->actingAs($buyer)
                ->post(route('shop.reviews.store', $product), [
                    'rating' => 4,
                    'comment' => 'Incomplete orders cannot be reviewed.',
                    'order_item_id' => $orderItem->id,
                ])
                ->assertForbidden();
        }

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_buyer_with_completed_order_can_review_and_refresh_product_rating(): void
    {
        $seller = $this->createUser(User::ROLE_SELLER);
        $product = $this->createPublicProduct($seller);
        $buyer = $this->createUser(User::ROLE_BUYER);
        $orderItem = $this->createOrderWithItem($buyer, $product, Order::STATUS_COMPLETED);

        $this->actingAs($buyer)
            ->post(route('shop.reviews.store', $product), [
                'rating' => 5,
                'comment' => 'Beautiful glaze, carefully packed against shocks.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', [
            'product_id' => $product->id,
            'user_id' => $buyer->id,
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'status' => Review::STATUS_VISIBLE,
        ]);

        $product->refresh();
        $this->assertEquals(5.00, $product->avg_rating);
        $this->assertSame(1, $product->review_count);
    }

    public function test_duplicate_review_for_same_order_item_is_blocked_but_new_completed_order_is_allowed(): void
    {
        $seller = $this->createUser(User::ROLE_SELLER);
        $product = $this->createPublicProduct($seller);
        $buyer = $this->createUser(User::ROLE_BUYER);
        $orderItem1 = $this->createOrderWithItem($buyer, $product, Order::STATUS_COMPLETED);

        // First attempt succeeds
        $this->actingAs($buyer)
            ->post(route('shop.reviews.store', $product), [
                'rating' => 5,
                'comment' => 'Very happy with my first purchase!',
                'order_item_id' => $orderItem1->id,
            ])
            ->assertSessionHas('success');

        // Resubmitting for the same order_item -> blocked
        $this->actingAs($buyer)
            ->post(route('shop.reviews.store', $product), [
                'rating' => 1,
                'comment' => 'Spam duplicate review for the old order.',
                'order_item_id' => $orderItem1->id,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('reviews', 1);

        // Submitting without order_item_id after every order is reviewed -> blocked
        $this->actingAs($buyer)
            ->post(route('shop.reviews.store', $product), [
                'rating' => 2,
                'comment' => 'No unreviewed orders left.',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('reviews', 1);

        // Buyer completes another order -> may review the new purchase
        $orderItem2 = $this->createOrderWithItem($buyer, $product, Order::STATUS_COMPLETED);

        $this->actingAs($buyer)
            ->post(route('shop.reviews.store', $product), [
                'rating' => 3,
                'comment' => 'Second purchase was okay.',
                'order_item_id' => $orderItem2->id,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseCount('reviews', 2);
        $product->refresh();
        $this->assertEquals(4.00, $product->avg_rating);
        $this->assertSame(2, $product->review_count);
    }

    public function test_review_validation_and_own_shop_restriction(): void
    {
        $seller = $this->createUser(User::ROLE_SELLER);
        $product = $this->createPublicProduct($seller);
        $buyer = $this->createUser(User::ROLE_BUYER);
        $this->createOrderWithItem($buyer, $product, Order::STATUS_COMPLETED);

        // Shop owner cannot review their own product
        $this->actingAs($seller)
            ->post(route('shop.reviews.store', $product), [
                'rating' => 5,
                'comment' => 'Praising my own product.',
            ])
            ->assertForbidden();

        // Rating out of range & comment too short
        $this->actingAs($buyer)
            ->post(route('shop.reviews.store', $product), [
                'rating' => 6,
                'comment' => 'Meh',
            ])
            ->assertSessionHasErrors(['rating', 'comment']);

        $this->actingAs($buyer)
            ->post(route('shop.reviews.store', $product), [
                'rating' => 0,
                'comment' => 'Invalid review with 0 stars.',
            ])
            ->assertSessionHasErrors('rating');
    }

    public function test_seller_can_reply_to_own_product_review_and_others_are_forbidden(): void
    {
        $seller = $this->createUser(User::ROLE_SELLER);
        $otherSeller = $this->createUser(User::ROLE_SELLER);
        $this->createPublicProduct($otherSeller, Shop::STATUS_APPROVED, Product::STATUS_ACTIVE);

        $buyer = $this->createUser(User::ROLE_BUYER);
        $product = $this->createPublicProduct($seller);
        $orderItem = $this->createOrderWithItem($buyer, $product, Order::STATUS_COMPLETED);

        $review = Review::create([
            'product_id' => $product->id,
            'user_id' => $buyer->id,
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'comment' => 'Sturdy packaging, fast delivery.',
        ]);

        // Buyer cannot reply
        $this->actingAs($buyer)
            ->patch(route('seller.reviews.reply', $review), ['seller_reply' => 'Impersonating the shop'])
            ->assertForbidden();

        // Seller of another shop cannot reply
        $this->actingAs($otherSeller)
            ->patch(route('seller.reviews.reply', $review), ['seller_reply' => 'Another shop replying on its behalf'])
            ->assertForbidden();

        // Shop owner views the list & replies
        $this->actingAs($seller)
            ->get(route('seller.reviews.index'))
            ->assertOk()
            ->assertSee('Sturdy packaging, fast delivery.');

        $this->actingAs($seller)
            ->patch(route('seller.reviews.reply', $review), [
                'seller_reply' => 'Thank you for supporting our pottery workshop!',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $review->refresh();
        $this->assertSame('Thank you for supporting our pottery workshop!', $review->seller_reply);
        $this->assertNotNull($review->replied_at);

        // The reply is shown on the public reviews page
        $this->get(route('products.reviews', $product))
            ->assertOk()
            ->assertSee('Thank you for supporting our pottery workshop!');

        // If the admin hides the review -> the seller may not reply
        $review->forceFill(['status' => Review::STATUS_HIDDEN])->save();
        $this->actingAs($seller)
            ->patch(route('seller.reviews.reply', $review), [
                'seller_reply' => 'Trying to reply to a hidden review',
            ])
            ->assertForbidden();
    }

    public function test_hidden_reviews_are_excluded_from_public_listing(): void
    {
        $seller = $this->createUser(User::ROLE_SELLER);
        $product = $this->createPublicProduct($seller);
        $buyer1 = $this->createUser(User::ROLE_BUYER);
        $buyer2 = $this->createUser(User::ROLE_BUYER);

        $item1 = $this->createOrderWithItem($buyer1, $product, Order::STATUS_COMPLETED);
        $item2 = $this->createOrderWithItem($buyer2, $product, Order::STATUS_COMPLETED);

        Review::create([
            'product_id' => $product->id, 'user_id' => $buyer1->id, 'order_item_id' => $item1->id,
            'rating' => 5, 'comment' => 'Valid review that should be visible.',
        ]);

        $hiddenReview = Review::create([
            'product_id' => $product->id, 'user_id' => $buyer2->id, 'order_item_id' => $item2->id,
            'rating' => 1, 'comment' => 'Violating content that was hidden.',
        ]);
        $hiddenReview->forceFill(['status' => Review::STATUS_HIDDEN])->save();
        $hiddenReview->refreshProductRating();

        $this->get(route('products.reviews', $product))
            ->assertOk()
            ->assertSee('Valid review that should be visible.')
            ->assertDontSee('Violating content that was hidden.');
    }
}
