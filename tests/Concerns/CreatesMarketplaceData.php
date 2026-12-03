<?php

namespace Tests\Concerns;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Str;

/** Hàm dựng dữ liệu mẫu dùng chung cho các test giỏ hàng, thanh toán, đơn hàng. */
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
        $category = Category::first() ?? Category::create(['name' => 'Gốm sứ', 'slug' => 'gom-su']);
        $name = 'Sản phẩm ' . Str::random(5);

        $product = new Product([
            'shop_id' => $shop->id, 'category_id' => $category->id, 'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::random(3), 'price' => $price, 'stock' => $stock,
        ]);
        $product->status = $status;
        $product->save();

        return $product;
    }

    /** Giỏ hàng của user (tạo nếu chưa có), không dùng $user->cart để tránh quan hệ bị cache. */
    protected function cartOf(User $user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id]);
    }

    /** Địa chỉ mới dạng mảng để gửi lên form checkout. */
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
