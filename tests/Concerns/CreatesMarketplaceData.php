<?php

namespace Tests\Concerns;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Str;

/** Helpers that build sample data shared by the cart, checkout and order tests. */
trait CreatesMarketplaceData
{
    protected function makeUser(string $role = User::ROLE_BUYER): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'status' => User::STATUS_ACTIVE])->save();

        return $user;
    }

    protected function makeShop(?User $owner = null, string $status = Shop::STATUS_APPROVED): Shop
    {
        $owner ??= $this->makeUser(User::ROLE_SELLER);
        $name = 'Shop ' . Str::random(5);

        $shop = new Shop(['user_id' => $owner->id, 'name' => $name, 'slug' => Str::slug($name) . '-' . Str::random(3)]);
        $shop->status = $status;
        $shop->save();

        return $shop;
    }

    protected function makeProduct(?Shop $shop = null, int $price = 100000, int $stock = 10, string $status = Product::STATUS_ACTIVE): Product
    {
        $shop ??= $this->makeShop();
        $category = Category::first() ?? Category::create(['name' => 'Ceramics', 'slug' => 'ceramics']);
        $name = 'Product ' . Str::random(5);

        $product = new Product([
            'shop_id' => $shop->id, 'category_id' => $category->id, 'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::random(3), 'price' => $price, 'stock' => $stock,
        ]);
        $product->status = $status;
        $product->save();

        return $product;
    }

    /** The user's cart (created if missing); avoids $user->cart so a cached relation cannot interfere. */
    protected function cartOf(User $user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id]);
    }

    /** A new address as an array to post to the checkout form. */
    protected function newAddressPayload(array $override = []): array
    {
        return array_merge([
            'address_id'     => 'new',
            'receiver_name'  => 'Nguyễn Thị Quỳnh',
            'receiver_phone' => '0912345678',
            'province'       => 'Hà Nội',
            'district'       => '',
            'ward'           => 'Phường Thanh Xuân',
            'address_line'   => 'Số 1 Nguyễn Trãi',
            'payment_method' => 'cod',
        ], $override);
    }
}
