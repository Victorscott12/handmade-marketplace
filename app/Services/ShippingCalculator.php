<?php

namespace App\Services;

/** Tính phí ship cho MỘT đơn (một shop). Thuần PHP, không phụ thuộc DB nên dễ kiểm thử. */
class ShippingCalculator
{
    public static function fee(int $subtotal, ?int $flatFee = null, ?int $freeThreshold = null): int
    {
        $flatFee       ??= (int) config('checkout.shipping.fee', 30000);
        $freeThreshold ??= (int) config('checkout.shipping.free_threshold', 500000);

        if ($subtotal <= 0) {
            return 0;
        }

        return $subtotal >= $freeThreshold ? 0 : $flatFee;
    }
}
