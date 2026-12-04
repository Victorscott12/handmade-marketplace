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
            'name' => 'Xưởng Nghệ Nhân Bảo Mật',
            'slug' => 'xuong-nghe-nhan-bao-mat',
        ]);
        $shop->forceFill(['status' => Shop::STATUS_APPROVED])->save();

        $category = Category::create([
            'name' => 'Gốm sứ nghệ thuật',
            'slug' => 'gom-su-nghe-thuat',
        ]);

        $product = new Product([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => 'Bình hoa gốm men ngọc',
            'slug' => 'binh-hoa-gom-men-ngoc',
            'description' => 'Sản phẩm dùng kiểm thử bảo mật',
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
                ->assertSee('Không tìm thấy người dùng phù hợp.');

            $this->actingAs($admin)
                ->get(route('admin.shops.index', ['q' => $payload]))
                ->assertOk()
                ->assertSee('Không có cửa hàng nào phù hợp.');

            $this->actingAs($admin)
                ->get(route('admin.products.index', ['q' => $payload]))
                ->assertOk()
                ->assertSee('Không có sản phẩm nào phù hợp.');

            $this->actingAs($admin)
                ->get(route('admin.categories.index', ['q' => $payload]))
                ->assertOk()
                ->assertSee('Chưa có danh mục nào.');

            $this->actingAs($admin)
                ->get(route('admin.reviews.index', ['q' => $payload]))
                ->assertOk()
                ->assertSee('Chưa có đánh giá nào phù hợp.');
        }

        // Bảng và dữ liệu vẫn nguyên vẹn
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

        // 1. Stored XSS trong bình luận đánh giá của người mua
        $this->actingAs($buyer)
            ->post(route('shop.reviews.store', $product), [
                'rating' => 5,
                'comment' => "Đánh giá thử {$scriptPayload}",
            ])
            ->assertRedirect();

        $review = Review::firstOrFail();

        // 2. Stored XSS trong phản hồi của người bán
        $this->actingAs($seller)
            ->patch(route('seller.reviews.reply', $review), [
                'seller_reply' => "Cảm ơn {$imgPayload}",
            ])
            ->assertRedirect();

        // Kiểm tra trang đánh giá công khai escape toàn bộ
        $publicView = $this->get(route('products.reviews', $product));
        $publicView->assertOk()
            ->assertDontSee($scriptPayload, false)
            ->assertDontSee($imgPayload, false)
            ->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(&quot;XSS&quot;)&gt;', false);

        // Kiểm tra trang đánh giá của seller escape toàn bộ
        $this->actingAs($seller)
            ->get(route('seller.reviews.index'))
            ->assertOk()
            ->assertDontSee($scriptPayload, false)
            ->assertDontSee($imgPayload, false);

        // Kiểm tra trang kiểm duyệt đánh giá của admin escape toàn bộ
        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertDontSee($scriptPayload, false)
            ->assertDontSee($imgPayload, false);

        // 3. Stored XSS trong tên danh mục
        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => "Đồ da {$scriptPayload}",
                'slug' => 'do-da-xss-test',
                'sort_order' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertDontSee($scriptPayload, false)
            ->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', false);

        // 4. Stored XSS trong lý do từ chối shop & sản phẩm
        $this->actingAs($admin)
            ->patch(route('admin.shops.status', $shop), [
                'status' => Shop::STATUS_REJECTED,
                'reject_reason' => "Từ chối {$scriptPayload}",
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
                'reject_reason' => "Lỗi {$imgPayload}",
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

        // 1. Xác nhận các form Blade đều nhúng trường _token (@csrf)
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('name="_token"', false);
        $this->actingAs($admin)->get(route('admin.shops.index'))->assertOk()->assertSee('name="_token"', false);
        $this->actingAs($admin)->get(route('admin.products.index'))->assertOk()->assertSee('name="_token"', false);
        $this->actingAs($admin)->get(route('admin.categories.create'))->assertOk()->assertSee('name="_token"', false);
        $this->actingAs($buyer)->get(route('products.reviews', $product))->assertOk()->assertSee('name="_token"', false);

        // 2. Xác nhận ValidateCsrfToken nằm trong nhóm middleware 'web' (sau khi Http Kernel sync vào router)
        $webMiddlewares = $this->app['router']->getMiddlewareGroups()['web'] ?? [];
        $this->assertContains(ValidateCsrfToken::class, $webMiddlewares);

        // 3. Kiểm thử thực thi ValidateCsrfToken khi chạy request giả lập ngoài môi trường testing
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'local';

        try {
            // Thiếu CSRF token -> 419 Page Expired
            $this->actingAs($buyer)
                ->post(route('shop.reviews.store', $product), [
                    'rating' => 5,
                    'comment' => 'Gửi đánh giá thiếu CSRF token',
                ])
                ->assertStatus(419);

            // CSRF token giả mạo -> 419 Page Expired
            $this->actingAs($admin)
                ->withSession(['_token' => 'valid-session-token'])
                ->patch(route('admin.users.update', $buyer), [
                    '_token' => 'forged-attacker-token',
                    'status' => User::STATUS_BLOCKED,
                ])
                ->assertStatus(419);

            $this->assertSame(User::STATUS_ACTIVE, $buyer->fresh()->status);
            $this->assertDatabaseCount('reviews', 0);

            // CSRF token hợp lệ -> thành công
            $this->actingAs($buyer)
                ->withSession(['_token' => 'valid-session-token'])
                ->post(route('shop.reviews.store', $product), [
                    '_token' => 'valid-session-token',
                    'rating' => 5,
                    'comment' => 'Gửi đánh giá hợp lệ kèm đúng CSRF token.',
                ])
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->assertDatabaseCount('reviews', 1);

            $review = Review::firstOrFail();

            // Seller trả lời thiếu CSRF token -> 419
            $this->actingAs($seller)
                ->withSession(['_token' => 'valid-session-token'])
                ->patch(route('seller.reviews.reply', $review), [
                    '_token' => 'wrong-token',
                    'seller_reply' => 'Giả mạo CSRF',
                ])
                ->assertStatus(419);

            $this->assertNull($review->fresh()->seller_reply);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
