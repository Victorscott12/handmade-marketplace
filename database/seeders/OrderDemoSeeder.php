<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\ShippingCalculator;
use Illuminate\Database\Seeder;

/**
 * TV4: sample orders in every status for buyer@example.com, for report screenshots / demoing
 * the "My orders" page without placing each order by hand.
 *
 * Run AFTER DatabaseSeeder:  php artisan db:seed --class=OrderDemoSeeder
 * (Running it again creates more orders; for a clean slate run migrate:fresh --seed first.)
 */
class OrderDemoSeeder extends Seeder
{
    public function run(): void
    {
        $buyer = User::where('email', 'buyer@example.com')->first();
        $products = Product::where('status', Product::STATUS_ACTIVE)->orderBy('id')->get();

        if (! $buyer || $products->count() < 4) {
            $this->command?->warn('buyer@example.com or the sample products are missing. Run `php artisan migrate:fresh --seed` first.');

            return;
        }

        $address = [
            'receiver_name' => $buyer->name, 'receiver_phone' => '0912345678', 'province' => 'Hà Nội',
            'district' => '', 'ward' => 'Phường Thanh Xuân', 'address_line' => '12 Khuất Duy Tiến',
        ];

        // [product index + quantity pairs, status, method, payment status, cancel reason, days ago]
        $scenarios = [
            [[0, 1], Order::STATUS_PENDING,   Order::PAYMENT_COD,           Order::PAY_UNPAID,   null, 0],
            [[1, 2], Order::STATUS_CONFIRMED, Order::PAYMENT_BANK_TRANSFER, Order::PAY_PAID,     null, 1],
            [[2, 3, 3, 2], Order::STATUS_SHIPPING, Order::PAYMENT_VNPAY,    Order::PAY_PAID,     null, 3],
            [[4, 2], Order::STATUS_COMPLETED, Order::PAYMENT_COD,           Order::PAY_PAID,     null, 8],
            [[5, 1], Order::STATUS_CANCELLED, Order::PAYMENT_COD,           Order::PAY_UNPAID,   'Ordered the wrong product', 5],
        ];

        foreach ($scenarios as [$lines, $status, $method, $payStatus, $cancelReason, $daysAgo]) {
            $this->makeOrder($buyer, $address, $products, $lines, $status, $method, $payStatus, $cancelReason, $daysAgo);
        }

        $this->command?->info('Created ' . count($scenarios) . ' sample orders for buyer@example.com.');
    }

    /** $lines is a flat list [product_index, quantity, product_index, quantity, ...] */
    private function makeOrder(User $buyer, array $address, $products, array $lines, string $status, string $method,
                               string $payStatus, ?string $cancelReason, int $daysAgo): void
    {
        $when = now()->subDays($daysAgo)->subHours(2);
        $pairs = array_chunk($lines, 2);

        $subtotal = 0;
        foreach ($pairs as [$i, $qty]) {
            $subtotal += $products[$i]->price * $qty;
        }
        $shipping = ShippingCalculator::fee($subtotal);

        $order = Order::create([
            'order_code'       => Order::generateOrderCode(),
            'checkout_code'    => Order::generateCheckoutCode(),
            'user_id'          => $buyer->id,
            'shop_id'          => $products[$pairs[0][0]]->shop_id,
            'receiver_name'    => $address['receiver_name'],
            'receiver_phone'   => $address['receiver_phone'],
            'shipping_address' => CheckoutService::formatAddress($address),
            'subtotal'         => $subtotal,
            'shipping_fee'     => $shipping,
            'total'            => $subtotal + $shipping,
            'payment_method'   => $method,
            'payment_status'   => $payStatus,
            'status'           => $status,
            'note'             => null,
            'cancel_reason'    => $cancelReason,
        ]);
        $order->forceFill(['created_at' => $when, 'updated_at' => $when])->save();

        foreach ($pairs as [$i, $qty]) {
            OrderItem::create([
                'order_id' => $order->id, 'product_id' => $products[$i]->id, 'product_name' => $products[$i]->name,
                'product_image' => null, 'price' => $products[$i]->price, 'quantity' => $qty,
                'subtotal' => $products[$i]->price * $qty,
            ]);
        }

        Payment::create([
            'order_id' => $order->id, 'method' => $method, 'amount' => $order->total,
            'status' => $payStatus === Order::PAY_PAID ? Payment::STATUS_SUCCESS : Payment::STATUS_PENDING,
            'transaction_code' => $payStatus === Order::PAY_PAID ? 'DEMO' . random_int(100000, 999999) : null,
            'paid_at' => $payStatus === Order::PAY_PAID ? $when : null,
        ]);

        // Status history walking up to the current status
        $path = match ($status) {
            Order::STATUS_PENDING   => [Order::STATUS_PENDING],
            Order::STATUS_CONFIRMED => [Order::STATUS_PENDING, Order::STATUS_CONFIRMED],
            Order::STATUS_SHIPPING  => [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_SHIPPING],
            Order::STATUS_COMPLETED => [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_SHIPPING, Order::STATUS_COMPLETED],
            default                 => [Order::STATUS_PENDING, Order::STATUS_CANCELLED],
        };
        $notes = [
            Order::STATUS_PENDING   => 'Order placed successfully, waiting for the seller to confirm.',
            Order::STATUS_CONFIRMED => 'The seller confirmed the order and is preparing it.',
            Order::STATUS_SHIPPING  => 'The order was handed over to the carrier.',
            Order::STATUS_COMPLETED => 'Delivered successfully.',
            Order::STATUS_CANCELLED => 'Cancelled by customer: ' . $cancelReason . '.',
        ];

        foreach ($path as $step => $s) {
            $h = OrderStatusHistory::create(['order_id' => $order->id, 'status' => $s, 'note' => $notes[$s], 'changed_by' => $buyer->id]);
            $h->forceFill(['created_at' => $when->copy()->addHours($step * 5), 'updated_at' => $when->copy()->addHours($step * 5)])->save();
        }
    }
}
