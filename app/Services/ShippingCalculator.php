<?php

namespace App\Services;

/** Computes the shipping fee for ONE order (one shop). Pure PHP, no DB dependency, so it is easy to test. */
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
