<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = User::ROLE_BUYER): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'status' => User::STATUS_ACTIVE])->save();

        return $user;
    }

    private function createMarketplaceFixture(): array
    {
        $admin = $this->createUser(User::ROLE_ADMIN);
        $seller = $this->createUser(User::ROLE_SELLER);
        $buyer = $this->createUser(User::ROLE_BUYER);

        $shop = new Shop([
            'user_id' => $seller->id,
            'name' => 'Security Artisan Workshop',
            'slug' => 'security-artisan-workshop',
        ]);
        $shop->forceFill(['status' => Shop::STATUS_APPROVED])->save();

        $category = Category::create([
            'name' => 'Art ceramics',
            'slug' => 'art-ceramics',
        ]);

        $product = new Product([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => 'Celadon ceramic vase',
            'slug' => 'celadon-ceramic-vase',
            'description' => 'Product used for security testing',
            'price' => 300000,
            'stock' => 10,
        ]);
        $product->forceFill(['status' => Product::STATUS_ACTIVE])->save();

        $order = Order::create([
            'order_code' => 'HM-SEC-001',
            'checkout_code' => 'CO-SEC-001',
            'user_id' => $buyer->id,
            'shop_id' => $shop->id,
            'receiver_name' => $buyer->name,
            'receiver_phone' => '0909888777',
            'shipping_address' => 'Hà Nội',
            'subtotal' => 300000,
            'shipping_fee' => 0,
            'total' => 300000,
            'payment_method' => Order::PAYMENT_COD,
            'payment_status' => Order::PAY_PAID,
            'status' => Order::STATUS_COMPLETED,
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 300000,
            'quantity' => 1,
            'subtotal' => 300000,
        ]);

        return compact('admin', 'seller', 'buyer', 'shop', 'category', 'product', 'order', 'orderItem');
    }

    public function test_sqli_payloads_in_admin_search_endpoints_are_neutralized(): void
    {
        $data = $this->createMarketplaceFixture();
        $admin = $data['admin'];

        $payloads = [
            "' OR '1'='1",
            "'; DROP TABLE products; --",
            "' UNION SELECT 1, password, email FROM users --",
            "%' OR 1=1 --",
        ];

        foreach ($payloads as $payload) {
            $this->actingAs($admin)
                ->get(route('admin.users.index', ['q' => $payload]))
                ->assertOk()
                ->assertSee('No matching users found.');

            $this->actingAs($admin)
                ->get(route('admin.shops.index', ['q' => $payload]))
                ->assertOk()
                ->assertSee('No matching shops found.');

            $this->actingAs($admin)
                ->get(route('admin.products.index', ['q' => $payload]))
                ->assertOk()
                ->assertSee('No matching products found.');

            $this->actingAs($admin)
                ->get(route('admin.categories.index', ['q' => $payload]))
                ->assertOk()
                ->assertSee('No categories yet.');

            $this->actingAs($admin)
                ->get(route('admin.reviews.index', ['q' => $payload]))
                ->assertOk()
                ->assertSee('No matching reviews found.');
        }

        // Tables and data remain intact
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('shops', 1);
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_stored_xss_in_reviews_replies_categories_and_reject_reasons_is_escaped(): void
    {
        $data = $this->createMarketplaceFixture();
        $admin = $data['admin'];
        $seller = $data['seller'];
        $buyer = $data['buyer'];
        $shop = $data['shop'];
        $product = $data['product'];

        $scriptPayload = "<script>alert('XSS')</script>";
        $imgPayload = '<img src=x onerror=alert("XSS")>';

        // 1. Stored XSS in the buyer review comment
        $this->actingAs($buyer)
            ->post(route('shop.reviews.store', $product), [
                'rating' => 5,
                'comment' => "Test review {$scriptPayload}",
            ])
            ->assertRedirect();

        $review = Review::firstOrFail();

        // 2. Stored XSS in the seller reply
        $this->actingAs($seller)
            ->patch(route('seller.reviews.reply', $review), [
                'seller_reply' => "Thanks {$imgPayload}",
            ])
            ->assertRedirect();

        // Verify the public reviews page escapes everything
        $publicView = $this->get(route('products.reviews', $product));
        $publicView->assertOk()
            ->assertDontSee($scriptPayload, false)
            ->assertDontSee($imgPayload, false)
            ->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(&quot;XSS&quot;)&gt;', false);

        // Verify the seller reviews page escapes everything
        $this->actingAs($seller)
            ->get(route('seller.reviews.index'))
            ->assertOk()
            ->assertDontSee($scriptPayload, false)
            ->assertDontSee($imgPayload, false);

        // Verify the admin review moderation page escapes everything
        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertDontSee($scriptPayload, false)
            ->assertDontSee($imgPayload, false);

        // 3. Stored XSS in the category name
        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => "Leather goods {$scriptPayload}",
                'slug' => 'leather-goods-xss-test',
                'sort_order' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertDontSee($scriptPayload, false)
            ->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', false);

        // 4. Stored XSS in shop & product rejection reasons
        $this->actingAs($admin)
            ->patch(route('admin.shops.status', $shop), [
                'status' => Shop::STATUS_REJECTED,
                'reject_reason' => "Rejected {$scriptPayload}",
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.shops.index'))
            ->assertOk()
            ->assertDontSee($scriptPayload, false)
            ->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', false);

        $this->actingAs($admin)
            ->patch(route('admin.products.status', $product), [
                'status' => Product::STATUS_REJECTED,
                'reject_reason' => "Error {$imgPayload}",
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertDontSee($imgPayload, false)
            ->assertSee('&lt;img src=x onerror=alert(&quot;XSS&quot;)&gt;', false);
    }

    public function test_reflected_xss_in_search_inputs_is_escaped(): void
    {
        $data = $this->createMarketplaceFixture();
        $admin = $data['admin'];

        $payload = '"><script>alert(1)</script>';

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => $payload]))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->actingAs($admin)
            ->get(route('admin.products.index', ['q' => $payload]))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_csrf_protection_blocks_missing_or_forged_tokens_and_forms_include_token(): void
    {
        $data = $this->createMarketplaceFixture();
        $admin = $data['admin'];
        $seller = $data['seller'];
        $buyer = $data['buyer'];
        $product = $data['product'];

        // 1. Confirm every Blade form embeds the _token field (@csrf)
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('name="_token"', false);
        $this->actingAs($admin)->get(route('admin.shops.index'))->assertOk()->assertSee('name="_token"', false);
        $this->actingAs($admin)->get(route('admin.products.index'))->assertOk()->assertSee('name="_token"', false);
        $this->actingAs($admin)->get(route('admin.categories.create'))->assertOk()->assertSee('name="_token"', false);
        $this->actingAs($buyer)->get(route('products.reviews', $product))->assertOk()->assertSee('name="_token"', false);

        // 2. Confirm ValidateCsrfToken is in the 'web' middleware group (after the HTTP Kernel syncs it into the router)
        $webMiddlewares = $this->app['router']->getMiddlewareGroups()['web'] ?? [];
        $this->assertContains(ValidateCsrfToken::class, $webMiddlewares);

        // 3. Exercise ValidateCsrfToken with simulated requests outside the testing environment
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'local';

        try {
            // Missing CSRF token -> 419 Page Expired
            $this->actingAs($buyer)
                ->post(route('shop.reviews.store', $product), [
                    'rating' => 5,
                    'comment' => 'Review submitted without a CSRF token',
                ])
                ->assertStatus(419);

            // Forged CSRF token -> 419 Page Expired
            $this->actingAs($admin)
                ->withSession(['_token' => 'valid-session-token'])
                ->patch(route('admin.users.update', $buyer), [
                    '_token' => 'forged-attacker-token',
                    'status' => User::STATUS_BLOCKED,
                ])
                ->assertStatus(419);

            $this->assertSame(User::STATUS_ACTIVE, $buyer->fresh()->status);
            $this->assertDatabaseCount('reviews', 0);

            // Valid CSRF token -> success
            $this->actingAs($buyer)
                ->withSession(['_token' => 'valid-session-token'])
                ->post(route('shop.reviews.store', $product), [
                    '_token' => 'valid-session-token',
                    'rating' => 5,
                    'comment' => 'Valid review submitted with the correct CSRF token.',
                ])
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->assertDatabaseCount('reviews', 1);

            $review = Review::firstOrFail();

            // Seller reply with an invalid CSRF token -> 419
            $this->actingAs($seller)
                ->withSession(['_token' => 'valid-session-token'])
                ->patch(route('seller.reviews.reply', $review), [
                    '_token' => 'wrong-token',
                    'seller_reply' => 'Forged CSRF',
                ])
                ->assertStatus(419);

            $this->assertNull($review->fresh()->seller_reply);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
