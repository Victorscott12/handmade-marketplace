<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Storage;

/** Nhãn tiếng Việt, màu và biểu tượng dùng chung cho các view đơn hàng (TV4, TV5 có thể dùng lại). */
class OrderLabels
{
    public const PAYMENT_METHODS = [
        Order::PAYMENT_COD           => 'Thanh toán khi nhận hàng (COD)',
        Order::PAYMENT_BANK_TRANSFER => 'Chuyển khoản ngân hàng',
        Order::PAYMENT_VNPAY         => 'Ví/Thẻ qua VNPay',
    ];

    public const PAYMENT_ICONS = [
        Order::PAYMENT_COD           => 'bi-cash-coin',
        Order::PAYMENT_BANK_TRANSFER => 'bi-bank',
        Order::PAYMENT_VNPAY         => 'bi-credit-card-2-front',
    ];

    public const PAYMENT_STATUSES = [
        Order::PAY_UNPAID   => 'Chưa thanh toán',
        Order::PAY_PAID     => 'Đã thanh toán',
        Order::PAY_FAILED   => 'Thanh toán lỗi',
        Order::PAY_REFUNDED => 'Đã hoàn tiền',
    ];

    /** Màu badge Bootstrap theo trạng thái đơn. */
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

    /** Các lý do hủy đơn cho khách chọn. */
    public const CANCEL_REASONS = [
        'Muốn thay đổi địa chỉ/số điện thoại nhận hàng',
        'Muốn đổi sản phẩm hoặc số lượng',
        'Đặt nhầm sản phẩm',
        'Tìm được giá tốt hơn ở nơi khác',
        'Không còn nhu cầu mua',
        'Lý do khác',
    ];

    public static function paymentMethod(string $method): string
    {
        return self::PAYMENT_METHODS[$method] ?? $method;
    }

    public static function paymentStatus(string $status): string
    {
        return self::PAYMENT_STATUSES[$status] ?? $status;
    }

    /** Định dạng tiền VND: 1.250.000 đ */
    public static function money(int|float|null $amount): string
    {
        return number_format((int) $amount, 0, ',', '.') . ' đ';
    }

    /** URL ảnh của dòng đơn hàng (ảnh snapshot lúc mua, không phụ thuộc sản phẩm còn hay không). */
    public static function itemImage(OrderItem $item): string
    {
        return $item->product_image ? Storage::url($item->product_image) : asset('images/no-image.svg');
    }
}
