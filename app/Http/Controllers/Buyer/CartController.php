<?php

namespace App\Http\Controllers\Buyer;

use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Buyer\AddToCartRequest;
use App\Http\Requests\Buyer\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** TV4: shopping cart (add / change quantity / remove), displayed grouped by seller. */
class CartController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    public function index(Request $request): View
    {
        return view('buyer.cart.index', ['summary' => $this->cart->summary($request->user())]);
    }

    /**
     * Add to cart. The form on the product detail page (TV3) POSTs to route('shop.cart.add') with:
     *   product_id (required), quantity (default 1), buy_now=1 (optional: "Buy now" goes straight to checkout).
     */
    public function add(AddToCartRequest $request): RedirectResponse
    {
        $product = Product::with('shop')->findOrFail($request->integer('product_id'));

        try {
            $this->cart->add($request->user(), $product, $request->quantity());
        } catch (CheckoutException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($request->boolean('buy_now')) {
            return redirect()->route('shop.checkout.show');
        }

        return back()->with('success', "Added \"{$product->name}\" to your cart.");
    }

    public function update(UpdateCartItemRequest $request, CartItem $item): RedirectResponse
    {
        $this->authorizeItem($request, $item);

        try {
            $this->cart->updateQuantity($item->load('product'), $request->integer('quantity'));
        } catch (CheckoutException $e) {
            return redirect()->route('shop.cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('shop.cart.index')->with('success', 'Quantity updated.');
    }

    public function destroy(Request $request, CartItem $item): RedirectResponse
    {
        $this->authorizeItem($request, $item);

        $name = $item->product->name ?? 'product';
        $item->delete();

        return redirect()->route('shop.cart.index')->with('success', "Removed \"{$name}\" from your cart.");
    }

    public function clear(Request $request): RedirectResponse
    {
        $this->cart->cartFor($request->user())->items()->delete();

        return redirect()->route('shop.cart.index')->with('success', 'Cart cleared.');
    }

    /** Only the cart owner may edit/remove its lines (prevents editing someone else's cart by changing the id in the URL). */
    private function authorizeItem(Request $request, CartItem $item): void
    {
        abort_unless($item->cart->user_id === $request->user()->id, 403);
    }
}
