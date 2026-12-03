<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Nghiệp vụ giỏ hàng (TV4). Controller chỉ nhận request rồi gọi vào đây.
 */
class CartService
{
    /**
     * Giỏ của người dùng (tạo nếu chưa có). Truy vấn trực tiếp thay vì quan hệ $user->cart
     * để không bị lỗi tạo giỏ trùng khi quan hệ đã được cache là null trong cùng một request.
     */
    public function cartFor(User $user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id]);
    }

    /** Số dòng sản phẩm trong giỏ (dùng cho huy hiệu trên menu). */
    public function count(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        return (int) CartItem::whereIn('cart_id', Cart::where('user_id', $user->id)->select('id'))->count();
    }

    /**
     * Lý do sản phẩm KHÔNG mua được, hoặc null nếu mua được.
     * Dùng chung cho: thêm giỏ, hiển thị giỏ, checkout.
     */
    public function unavailableReason(Product $product, ?User $buyer = null): ?string
    {
        $product->loadMissing('shop');

        if ($product->trashed() || $product->status !== Product::STATUS_ACTIVE) {
            return 'Sản phẩm không còn được bán.';
        }

        if (! $product->shop || $product->shop->status !== Shop::STATUS_APPROVED) {
            return 'Cửa hàng này đang tạm ngưng hoạt động.';
        }

        if ($buyer && $product->shop->user_id === $buyer->id) {
            return 'Bạn không thể mua sản phẩm của chính cửa hàng mình.';
        }

        if ($product->stock <= 0) {
            return 'Sản phẩm đã hết hàng.';
        }

        return null;
    }

    /** Vấn đề của một dòng giỏ (hết hàng, quá tồn kho...) hoặc null nếu ổn. */
    public function itemIssue(CartItem $item, ?User $buyer = null): ?string
    {
        $reason = $this->unavailableReason($item->product, $buyer);

        if ($reason) {
            return $reason;
        }

        if ($item->quantity > $item->product->stock) {
            return "Chỉ còn {$item->product->stock} sản phẩm trong kho, vui lòng giảm số lượng.";
        }

        return null;
    }

    /**
     * Thêm sản phẩm vào giỏ (cộng dồn nếu đã có).
     *
     * @throws CheckoutException
     */
    public function add(User $user, Product $product, int $quantity): CartItem
    {
        if ($reason = $this->unavailableReason($product, $user)) {
            throw new CheckoutException($reason);
        }

        $cart = $this->cartFor($user);
        $item = $cart->items()->firstOrNew(['product_id' => $product->id]);

        $current = $item->exists ? $item->quantity : 0;
        $wanted  = $current + $quantity;
        $limit   = min($product->stock, (int) config('checkout.max_quantity_per_item', 99));

        if ($wanted > $limit) {
            $msg = $current > 0
                ? "Trong giỏ đã có {$current} sản phẩm này, bạn chỉ có thể mua tối đa {$limit}."
                : "Chỉ còn {$product->stock} sản phẩm trong kho.";

            throw new CheckoutException($msg);
        }

        $item->quantity = $wanted;
        $item->save();

        return $item;
    }

    /**
     * Đổi số lượng một dòng giỏ.
     *
     * @throws CheckoutException
     */
    public function updateQuantity(CartItem $item, int $quantity): CartItem
    {
        $product = $item->product;
        $limit   = min($product->stock, (int) config('checkout.max_quantity_per_item', 99));

        if ($quantity > $limit) {
            throw new CheckoutException("Chỉ có thể mua tối đa {$limit} sản phẩm \"{$product->name}\".");
        }

        $item->update(['quantity' => $quantity]);

        return $item;
    }

    /**
     * Dữ liệu cho trang giỏ hàng / checkout: sản phẩm gom theo từng shop.
     *
     * @return array{groups: Collection, subtotal: int, shipping: int, total: int, has_issues: bool, item_count: int}
     */
    public function summary(User $user): array
    {
        $cart = $this->cartFor($user);

        $items = $cart->items()
            ->with(['product.shop', 'product.primaryImage', 'product.images'])
            ->orderBy('id')
            ->get();

        $groups = $items
            ->groupBy(fn (CartItem $i) => $i->product->shop_id)
            ->map(function (Collection $shopItems) use ($user) {
                $shop = $shopItems->first()->product->shop;

                $shopItems->each(fn (CartItem $i) => $i->setAttribute('issue', $this->itemIssue($i, $user)));

                $subtotal = (int) $shopItems->sum(fn (CartItem $i) => $i->subtotal);
                $shipping = ShippingCalculator::fee($subtotal);

                return [
                    'shop'     => $shop,
                    'items'    => $shopItems,
                    'subtotal' => $subtotal,
                    'shipping' => $shipping,
                    'total'    => $subtotal + $shipping,
                ];
            })
            ->values();

        return [
            'groups'     => $groups,
            'subtotal'   => (int) $groups->sum('subtotal'),
            'shipping'   => (int) $groups->sum('shipping'),
            'total'      => (int) $groups->sum('total'),
            'has_issues' => $items->contains(fn (CartItem $i) => $i->issue !== null),
            'item_count' => $items->count(),
        ];
    }
}
