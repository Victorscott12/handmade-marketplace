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

/** TV4: giỏ hàng (thêm / sửa số lượng / xóa), hiển thị gom theo từng người bán. */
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
     * Thêm vào giỏ. Form ở trang chi tiết sản phẩm (TV3) gửi POST tới route('shop.cart.add') với:
     *   product_id (bắt buộc), quantity (mặc định 1), buy_now=1 (tùy chọn: "Mua ngay" sang thẳng thanh toán).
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

        return back()->with('success', "Đã thêm \"{$product->name}\" vào giỏ hàng.");
    }

    public function update(UpdateCartItemRequest $request, CartItem $item): RedirectResponse
    {
        $this->authorizeItem($request, $item);

        try {
            $this->cart->updateQuantity($item->load('product'), $request->integer('quantity'));
        } catch (CheckoutException $e) {
            return redirect()->route('shop.cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('shop.cart.index')->with('success', 'Đã cập nhật số lượng.');
    }

    public function destroy(Request $request, CartItem $item): RedirectResponse
    {
        $this->authorizeItem($request, $item);

        $name = $item->product->name ?? 'sản phẩm';
        $item->delete();

        return redirect()->route('shop.cart.index')->with('success', "Đã xóa \"{$name}\" khỏi giỏ hàng.");
    }

    public function clear(Request $request): RedirectResponse
    {
        $this->cart->cartFor($request->user())->items()->delete();

        return redirect()->route('shop.cart.index')->with('success', 'Đã xóa toàn bộ giỏ hàng.');
    }

    /** Chỉ chủ giỏ hàng mới được sửa/xóa dòng của giỏ đó (chống sửa giỏ người khác bằng cách đổi id trên URL). */
    private function authorizeItem(Request $request, CartItem $item): void
    {
        abort_unless($item->cart->user_id === $request->user()->id, 403);
    }
}
