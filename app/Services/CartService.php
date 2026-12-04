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
 * Cart business logic (TV4). Controllers only receive the request and delegate here.
 */
class CartService
{
    /**
     * The user's cart (created if missing). Queried directly instead of via $user->cart
     * to avoid creating a duplicate cart when the relation was already cached as null in the same request.
     */
    public function cartFor(User $user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id]);
    }

    /** Number of product lines in the cart (used for the menu badge). */
    public function count(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        return (int) CartItem::whereIn('cart_id', Cart::where('user_id', $user->id)->select('id'))->count();
    }

    /**
     * Why a product CANNOT be bought, or null if it can.
     * Shared by: add to cart, cart display, checkout.
     */
    public function unavailableReason(Product $product, ?User $buyer = null): ?string
    {
        $product->loadMissing('shop');

        if ($product->trashed() || $product->status !== Product::STATUS_ACTIVE) {
            return 'This product is no longer available.';
        }

        if (! $product->shop || $product->shop->status !== Shop::STATUS_APPROVED) {
            return 'This shop is temporarily closed.';
        }

        if ($buyer && $product->shop->user_id === $buyer->id) {
            return 'You cannot buy products from your own shop.';
        }

        if ($product->stock <= 0) {
            return 'This product is out of stock.';
        }

        return null;
    }

    /** Problem with a cart line (out of stock, quantity above stock...) or null if fine. */
    public function itemIssue(CartItem $item, ?User $buyer = null): ?string
    {
        $reason = $this->unavailableReason($item->product, $buyer);

        if ($reason) {
            return $reason;
        }

        if ($item->quantity > $item->product->stock) {
            return "Only {$item->product->stock} left in stock, please reduce the quantity.";
        }

        return null;
    }

    /**
     * Add a product to the cart (quantities accumulate if already present).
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
                ? "You already have {$current} of this product in your cart; the maximum you can buy is {$limit}."
                : "Only {$product->stock} left in stock.";

            throw new CheckoutException($msg);
        }

        $item->quantity = $wanted;
        $item->save();

        return $item;
    }

    /**
     * Change the quantity of a cart line.
     *
     * @throws CheckoutException
     */
    public function updateQuantity(CartItem $item, int $quantity): CartItem
    {
        $product = $item->product;
        $limit   = min($product->stock, (int) config('checkout.max_quantity_per_item', 99));

        if ($quantity > $limit) {
            throw new CheckoutException("You can buy at most {$limit} of \"{$product->name}\".");
        }

        $item->update(['quantity' => $quantity]);

        return $item;
    }

    /**
     * Data for the cart / checkout pages: products grouped by shop.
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
