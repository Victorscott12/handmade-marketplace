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

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = User::ROLE_BUYER, string $status = User::STATUS_ACTIVE): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'status' => $status])->save();

        return $user;
    }

    private function createShop(User $owner, string $status = Shop::STATUS_PENDING, string $name = 'Handicraft Workshop Test'): Shop
    {
        $shop = new Shop([
            'user_id' => $owner->id,
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(5),
            'description' => 'Test shop description',
        ]);
        $shop->forceFill(['status' => $status])->save();

        return $shop;
    }

    private function createCategory(string $name = 'Ceramics'): Category
    {
        return Category::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(4),
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    private function createProduct(Shop $shop, Category $category, string $status = Product::STATUS_PENDING, string $name = 'Sample ceramic vase'): Product
    {
        $product = new Product([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(5),
            'description' => 'Handmade product',
            'price' => 250000,
            'stock' => 10,
        ]);
        $product->forceFill(['status' => $status])->save();

        return $product;
    }

    public function test_non_admin_cannot_access_admin_routes(): void
    {
        $buyer = $this->createUser(User::ROLE_BUYER);
        $seller = $this->createUser(User::ROLE_SELLER);
        $shop = $this->createShop($seller, Shop::STATUS_APPROVED);
        $category = $this->createCategory();
        $product = $this->createProduct($shop, $category, Product::STATUS_ACTIVE);

        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/users')->assertRedirect(route('login'));

        foreach ([$buyer, $seller] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('admin.dashboard'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.shops.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.products.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.categories.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.reviews.index'))->assertForbidden();

            $this->actingAs($nonAdmin)
                ->patch(route('admin.users.update', $buyer), ['status' => User::STATUS_BLOCKED])
                ->assertForbidden();
            $this->actingAs($nonAdmin)
                ->patch(route('admin.shops.status', $shop), ['status' => Shop::STATUS_REJECTED, 'reject_reason' => 'Test'])
                ->assertForbidden();
            $this->actingAs($nonAdmin)
                ->patch(route('admin.products.status', $product), ['status' => Product::STATUS_HIDDEN])
                ->assertForbidden();
        }
    }

    public function test_admin_dashboard_aggregates_kpis_and_recent_orders(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);
        $seller = $this->createUser(User::ROLE_SELLER);
        $buyer = $this->createUser(User::ROLE_BUYER);
        $this->createUser(User::ROLE_BUYER, User::STATUS_BLOCKED);

        $approvedShop = $this->createShop($seller, Shop::STATUS_APPROVED, 'Approved Shop');
        $pendingSeller = $this->createUser(User::ROLE_SELLER);
        $this->createShop($pendingSeller, Shop::STATUS_PENDING, 'Pending Shop');

        $category = $this->createCategory('Woodwork');
        $this->createProduct($approvedShop, $category, Product::STATUS_ACTIVE, 'Wooden statue');
        $this->createProduct($approvedShop, $category, Product::STATUS_PENDING, 'Pending wooden plate');

        Order::create([
            'order_code' => 'HM-TEST-001',
            'checkout_code' => 'CO-TEST-001',
            'user_id' => $buyer->id,
            'shop_id' => $approvedShop->id,
            'receiver_name' => $buyer->name,
            'receiver_phone' => '0901112223',
            'shipping_address' => 'Hà Nội',
            'subtotal' => 500000,
            'shipping_fee' => 30000,
            'total' => 530000,
            'payment_method' => Order::PAYMENT_COD,
            'payment_status' => Order::PAY_PAID,
            'status' => Order::STATUS_COMPLETED,
        ]);

        Order::create([
            'order_code' => 'HM-TEST-002',
            'checkout_code' => 'CO-TEST-002',
            'user_id' => $buyer->id,
            'shop_id' => $approvedShop->id,
            'receiver_name' => $buyer->name,
            'receiver_phone' => '0901112223',
            'shipping_address' => 'Hà Nội',
            'subtotal' => 200000,
            'shipping_fee' => 0,
            'total' => 200000,
            'payment_method' => Order::PAYMENT_COD,
            'payment_status' => Order::PAY_UNPAID,
            'status' => Order::STATUS_PENDING,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['users'] === 5
                    && $stats['blocked_users'] === 1
                    && $stats['sellers'] === 2
                    && $stats['pending_shops'] === 1
                    && $stats['pending_products'] === 1
                    && $stats['orders'] === 2
                    && $stats['revenue'] === 530000;
            })
            ->assertSee('530.000 VND')
            ->assertSee('HM-TEST-001')
            ->assertSee('HM-TEST-002');
    }

    public function test_admin_can_filter_block_and_unblock_users(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);
        $buyer = $this->createUser(User::ROLE_BUYER);
        $buyer->forceFill(['name' => 'Nguyễn Văn Khóa', 'email' => 'khoa@test.vn'])->save();

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => 'khoa@test.vn', 'role' => User::ROLE_BUYER]))
            ->assertOk()
            ->assertSee('Nguyễn Văn Khóa');

        $this->actingAs($admin)
            ->get(route('admin.users.show', $buyer))
            ->assertOk()
            ->assertSee('khoa@test.vn');

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $buyer), ['status' => User::STATUS_BLOCKED])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(User::STATUS_BLOCKED, $buyer->fresh()->status);

        // Log the admin out before trying to log in with the locked account
        $this->post(route('logout'));
        $this->assertGuest();

        // A locked account cannot log in
        $this->post('/login', ['email' => 'khoa@test.vn', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // A locked account with an existing session is redirected to the login page
        $this->actingAs($buyer->fresh())
            ->post(route('profile.become-seller'))
            ->assertRedirect(route('login'));

        $sellerBlocked = $this->createUser(User::ROLE_SELLER, User::STATUS_BLOCKED);
        $this->actingAs($sellerBlocked)
            ->get(route('seller.dashboard'))
            ->assertRedirect(route('login'));

        // Admin unlocks the account again
        $this->actingAs($admin)
            ->patch(route('admin.users.update', $buyer), ['status' => User::STATUS_ACTIVE])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(User::STATUS_ACTIVE, $buyer->fresh()->status);
    }

    public function test_admin_cannot_block_self(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $admin), ['status' => User::STATUS_BLOCKED])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(User::STATUS_ACTIVE, $admin->fresh()->status);
    }

    public function test_admin_shop_approval_and_rejection_requires_reason(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);
        $applicant = $this->createUser(User::ROLE_BUYER);
        $shop = $this->createShop($applicant, Shop::STATUS_PENDING, 'Rattan Bamboo Workshop');

        // Rejecting without a reason -> validation error
        $this->actingAs($admin)
            ->patch(route('admin.shops.status', $shop), [
                'status' => Shop::STATUS_REJECTED,
                'reject_reason' => '',
            ])
            ->assertSessionHasErrors('reject_reason');

        $this->assertSame(Shop::STATUS_PENDING, $shop->fresh()->status);

        // Rejecting with a reason -> reject_reason is saved
        $this->actingAs($admin)
            ->patch(route('admin.shops.status', $shop), [
                'status' => Shop::STATUS_REJECTED,
                'reject_reason' => 'Missing illustrative photos of the handmade products.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $shop->refresh();
        $this->assertSame(Shop::STATUS_REJECTED, $shop->status);
        $this->assertSame('Missing illustrative photos of the handmade products.', $shop->reject_reason);

        // Approving the shop -> clears reject_reason and promotes buyer -> seller if needed
        $this->actingAs($admin)
            ->patch(route('admin.shops.status', $shop), [
                'status' => Shop::STATUS_APPROVED,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $shop->refresh();
        $this->assertSame(Shop::STATUS_APPROVED, $shop->status);
        $this->assertNull($shop->reject_reason);
        $this->assertSame(User::ROLE_SELLER, $applicant->fresh()->role);

        // Suspend the shop
        $this->actingAs($admin)
            ->patch(route('admin.shops.status', $shop), [
                'status' => Shop::STATUS_SUSPENDED,
                'reject_reason' => 'Suspended pending information verification.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Shop::STATUS_SUSPENDED, $shop->fresh()->status);
    }

    public function test_admin_product_approval_rejection_and_hiding(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);
        $seller = $this->createUser(User::ROLE_SELLER);
        $shop = $this->createShop($seller, Shop::STATUS_APPROVED);
        $category = $this->createCategory();
        $product = $this->createProduct($shop, $category, Product::STATUS_PENDING, 'Paper lantern');

        // Rejecting without a reason -> error
        $this->actingAs($admin)
            ->patch(route('admin.products.status', $product), [
                'status' => Product::STATUS_REJECTED,
                'reject_reason' => '',
            ])
            ->assertSessionHasErrors('reject_reason');

        $this->assertSame(Product::STATUS_PENDING, $product->fresh()->status);

        // Rejecting with a reason
        $this->actingAs($admin)
            ->patch(route('admin.products.status', $product), [
                'status' => Product::STATUS_REJECTED,
                'reject_reason' => 'Product images are not sharp enough.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $product->refresh();
        $this->assertSame(Product::STATUS_REJECTED, $product->status);
        $this->assertSame('Product images are not sharp enough.', $product->reject_reason);

        // Approve the product
        $this->actingAs($admin)
            ->patch(route('admin.products.status', $product), [
                'status' => Product::STATUS_ACTIVE,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $product->refresh();
        $this->assertSame(Product::STATUS_ACTIVE, $product->status);
        $this->assertNull($product->reject_reason);

        // Hide the product
        $this->actingAs($admin)
            ->patch(route('admin.products.status', $product), [
                'status' => Product::STATUS_HIDDEN,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Product::STATUS_HIDDEN, $product->fresh()->status);
    }

    public function test_admin_category_crud_and_delete_protection(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);
        $seller = $this->createUser(User::ROLE_SELLER);
        $shop = $this->createShop($seller, Shop::STATUS_APPROVED);

        // Create a new category
        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Woven rattan goods',
                'slug' => '',
                'description' => 'Handmade rattan products',
                'sort_order' => 5,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $category = Category::where('slug', 'woven-rattan-goods')->first();
        $this->assertNotNull($category);

        // Duplicate slugs are not allowed
        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Another category',
                'slug' => 'woven-rattan-goods',
                'sort_order' => 1,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('slug');

        // Update the category
        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Rattan fine art',
                'slug' => 'rattan-fine-art',
                'description' => 'New description',
                'sort_order' => 2,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $category->refresh();
        $this->assertSame('Rattan fine art', $category->name);
        $this->assertSame('rattan-fine-art', $category->slug);

        // Attach a product to the category -> deletion is blocked
        $this->createProduct($shop, $category, Product::STATUS_ACTIVE, 'Rattan basket');

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        // Empty category -> deleted successfully
        $emptyCategory = $this->createCategory('Empty category');

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $emptyCategory))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $emptyCategory->id]);
    }

    public function test_admin_can_hide_and_restore_review_and_refresh_product_rating(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);
        $seller = $this->createUser(User::ROLE_SELLER);
        $buyer1 = $this->createUser(User::ROLE_BUYER);
        $buyer2 = $this->createUser(User::ROLE_BUYER);

        $shop = $this->createShop($seller, Shop::STATUS_APPROVED);
        $category = $this->createCategory();
        $product = $this->createProduct($shop, $category, Product::STATUS_ACTIVE);

        $order1 = Order::create([
            'order_code' => 'HM-R1', 'checkout_code' => 'CO-R1',
            'user_id' => $buyer1->id, 'shop_id' => $shop->id,
            'receiver_name' => $buyer1->name, 'receiver_phone' => '0900000001',
            'shipping_address' => 'HN', 'subtotal' => 250000, 'shipping_fee' => 0, 'total' => 250000,
            'payment_method' => Order::PAYMENT_COD, 'payment_status' => Order::PAY_PAID, 'status' => Order::STATUS_COMPLETED,
        ]);
        $item1 = OrderItem::create([
            'order_id' => $order1->id, 'product_id' => $product->id, 'product_name' => $product->name,
            'price' => 250000, 'quantity' => 1, 'subtotal' => 250000,
        ]);

        $order2 = Order::create([
            'order_code' => 'HM-R2', 'checkout_code' => 'CO-R2',
            'user_id' => $buyer2->id, 'shop_id' => $shop->id,
            'receiver_name' => $buyer2->name, 'receiver_phone' => '0900000002',
            'shipping_address' => 'HN', 'subtotal' => 250000, 'shipping_fee' => 0, 'total' => 250000,
            'payment_method' => Order::PAYMENT_COD, 'payment_status' => Order::PAY_PAID, 'status' => Order::STATUS_COMPLETED,
        ]);
        $item2 = OrderItem::create([
            'order_id' => $order2->id, 'product_id' => $product->id, 'product_name' => $product->name,
            'price' => 250000, 'quantity' => 1, 'subtotal' => 250000,
        ]);

        $goodReview = Review::create([
            'product_id' => $product->id, 'user_id' => $buyer1->id, 'order_item_id' => $item1->id,
            'rating' => 5, 'comment' => 'Beautiful and finely crafted product.',
        ]);
        $badReview = Review::create([
            'product_id' => $product->id, 'user_id' => $buyer2->id, 'order_item_id' => $item2->id,
            'rating' => 1, 'comment' => 'Spam advertising that violates the rules.',
        ]);
        $badReview->refreshProductRating();

        $this->assertEquals(3.00, $product->fresh()->avg_rating);
        $this->assertSame(2, $product->fresh()->review_count);

        // Admin hides the violating review
        $this->actingAs($admin)
            ->patch(route('admin.reviews.status', $badReview), ['status' => Review::STATUS_HIDDEN])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Review::STATUS_HIDDEN, $badReview->fresh()->status);
        $this->assertEquals(5.00, $product->fresh()->avg_rating);
        $this->assertSame(1, $product->fresh()->review_count);

        // Admin makes the review visible again
        $this->actingAs($admin)
            ->patch(route('admin.reviews.status', $badReview), ['status' => Review::STATUS_VISIBLE])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Review::STATUS_VISIBLE, $badReview->fresh()->status);
        $this->assertEquals(3.00, $product->fresh()->avg_rating);
        $this->assertSame(2, $product->fresh()->review_count);

        // Filter reviews by rating & status on the Admin page
        $this->actingAs($admin)
            ->get(route('admin.reviews.index', ['rating' => 5, 'status' => Review::STATUS_VISIBLE]))
            ->assertOk()
            ->assertSee('Beautiful and finely crafted product.')
            ->assertDontSee('Spam advertising that violates the rules.');
    }
}
