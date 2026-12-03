<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Đặt hàng (TV4): biến giỏ hàng thành các đơn, MỖI SHOP MỘT ĐƠN (cùng checkout_code).
 * Toàn bộ chạy trong một transaction: lỗi ở bất kỳ bước nào thì không có gì bị ghi.
 */
class CheckoutService
{
    public function __construct(private CartService $cartService)
    {
    }

    /** Ghép địa chỉ thành một chuỗi, bỏ qua phần trống (vì cấp huyện đã bỏ nên có thể trống). */
    public static function formatAddress(array $a): string
    {
        $parts = array_map('trim', [
            $a['address_line'] ?? '', $a['ward'] ?? '', $a['district'] ?? '', $a['province'] ?? '',
        ]);

        return implode(', ', array_filter($parts, fn ($p) => $p !== ''));
    }

    /**
     * @param  array{receiver_name:string,receiver_phone:string,province:string,district?:?string,ward:string,address_line:string}  $address
     * @return Collection<int, Order>  các đơn vừa tạo (cùng một checkout_code)
     *
     * @throws CheckoutException
     */
    public function place(User $user, array $address, string $paymentMethod, ?string $note = null): Collection
    {
        $checkoutCode = Order::generateCheckoutCode();

        DB::transaction(function () use ($user, $address, $paymentMethod, $note, $checkoutCode) {
            $cart = Cart::where('user_id', $user->id)->first();
            $cartItems = $cart ? $cart->items()->get() : collect();

            if ($cartItems->isEmpty()) {
                throw new CheckoutException('Giỏ hàng của bạn đang trống.');
            }

            // Khóa các dòng sản phẩm để 2 người cùng mua món cuối không bị trừ kho âm.
            $products = Product::withTrashed()
                ->with(['shop', 'primaryImage', 'images'])
                ->whereIn('id', $cartItems->pluck('product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($cartItems as $line) {
                $product = $products[$line->product_id];

                if ($reason = $this->cartService->unavailableReason($product, $user)) {
                    throw new CheckoutException("\"{$product->name}\": {$reason}");
                }

                if ($line->quantity > $product->stock) {
                    throw new CheckoutException(
                        "\"{$product->name}\" chỉ còn {$product->stock} sản phẩm, vui lòng cập nhật giỏ hàng."
                    );
                }
            }

            $receiver = [
                'receiver_name'    => trim($address['receiver_name']),
                'receiver_phone'   => trim($address['receiver_phone']),
                'shipping_address' => self::formatAddress($address),
            ];

            foreach ($cartItems->groupBy(fn ($l) => $products[$l->product_id]->shop_id) as $shopId => $lines) {
                $subtotal = (int) $lines->sum(fn ($l) => $l->quantity * $products[$l->product_id]->price);
                $shipping = ShippingCalculator::fee($subtotal);

                $order = Order::create($receiver + [
                    'order_code'     => Order::generateOrderCode(),
                    'checkout_code'  => $checkoutCode,
                    'user_id'        => $user->id,
                    'shop_id'        => $shopId,
                    'subtotal'       => $subtotal,
                    'shipping_fee'   => $shipping,
                    'total'          => $subtotal + $shipping,
                    'payment_method' => $paymentMethod,
                    'payment_status' => Order::PAY_UNPAID,
                    'status'         => Order::STATUS_PENDING,
                    'note'           => $note ? trim($note) : null,
                ]);

                foreach ($lines as $line) {
                    $product = $products[$line->product_id];
                    $image   = $product->primaryImage ?? $product->images->first();

                    OrderItem::create([
                        'order_id'      => $order->id,
                        'product_id'    => $product->id,
                        'product_name'  => $product->name,        // snapshot
                        'product_image' => $image?->path,         // snapshot
                        'price'         => $product->price,       // snapshot
                        'quantity'      => $line->quantity,
                        'subtotal'      => $line->quantity * $product->price,
                    ]);

                    // Trừ kho an toàn: chỉ trừ khi còn đủ, nếu không số dòng bị ảnh hưởng = 0.
                    $affected = Product::whereKey($product->id)
                        ->where('stock', '>=', $line->quantity)
                        ->decrement('stock', $line->quantity);

                    if ($affected === 0) {
                        throw new CheckoutException("\"{$product->name}\" vừa hết hàng, vui lòng thử lại.");
                    }
                }

                OrderStatusHistory::create([
                    'order_id'   => $order->id,
                    'status'     => Order::STATUS_PENDING,
                    'note'       => 'Đặt hàng thành công, chờ người bán xác nhận.',
                    'changed_by' => $user->id,
                ]);

                Payment::create([
                    'order_id' => $order->id,
                    'method'   => $paymentMethod,
                    'amount'   => $order->total,
                    'status'   => Payment::STATUS_PENDING,
                ]);
            }

            $cart->items()->delete();
        });

        return Order::with(['items', 'shop'])
            ->where('checkout_code', $checkoutCode)
            ->orderBy('id')
            ->get();
    }
}
