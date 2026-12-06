<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Storage;

/** Labels, colours and icons shared by the order views (TV4; TV5 can reuse them). */
class OrderLabels
{
    public const PAYMENT_METHODS = [
        Order::PAYMENT_COD           => 'Cash on delivery (COD)',
        Order::PAYMENT_BANK_TRANSFER => 'Bank transfer',
        Order::PAYMENT_VNPAY         => 'VNPay (card / e-wallet)',
    ];

    public const PAYMENT_ICONS = [
        Order::PAYMENT_COD           => 'bi-cash-coin',
        Order::PAYMENT_BANK_TRANSFER => 'bi-bank',
        Order::PAYMENT_VNPAY         => 'bi-credit-card-2-front',
    ];

    /** Order status labels (English). Use these instead of the model's labels in TV4 views. */
    public const STATUS_LABELS = [
        Order::STATUS_PENDING   => 'Pending',
        Order::STATUS_CONFIRMED => 'Confirmed',
        Order::STATUS_SHIPPING  => 'Shipping',
        Order::STATUS_COMPLETED => 'Completed',
        Order::STATUS_CANCELLED => 'Cancelled',
    ];

    public const PAYMENT_STATUSES = [
        Order::PAY_UNPAID   => 'Unpaid',
        Order::PAY_PAID     => 'Paid',
        Order::PAY_FAILED   => 'Payment failed',
        Order::PAY_REFUNDED => 'Refunded',
    ];

    /** Bootstrap badge colour per order status. */
    public const STATUS_COLORS = [
        Order::STATUS_PENDING   => 'warning',
        Order::STATUS_CONFIRMED => 'info',
        Order::STATUS_SHIPPING  => 'primary',
        Order::STATUS_COMPLETED => 'success',
        Order::STATUS_CANCELLED => 'secondary',
    ];

    public const PAYMENT_STATUS_COLORS = [
        Order::PAY_UNPAID   => 'secondary',
        Order::PAY_PAID     => 'success',
        Order::PAY_FAILED   => 'danger',
        Order::PAY_REFUNDED => 'info',
    ];

    /** Cancellation reasons the customer can choose from. */
    public const CANCEL_REASONS = [
        'I want to change the delivery address / phone number',
        'I want to change the product or quantity',
        'Ordered the wrong product',
        'Found a better price elsewhere',
        'No longer need it',
        'Other reason',
    ];

    public static function status(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? $status;
    }

    public static function paymentMethod(string $method): string
    {
        return self::PAYMENT_METHODS[$method] ?? $method;
    }

    public static function paymentStatus(string $status): string
    {
        return self::PAYMENT_STATUSES[$status] ?? $status;
    }

    /** Format VND amounts: 1.250.000 VND */
    public static function money(int|float|null $amount): string
    {
        return number_format((int) $amount, 0, ',', '.') . ' VND';
    }

    /** Image URL of an order line (snapshot taken at purchase time, independent of the product still existing). */
    public static function itemImage(OrderItem $item): string
    {
        return $item->product_image ? Storage::url($item->product_image) : asset('images/no-image.svg');
    }
}
