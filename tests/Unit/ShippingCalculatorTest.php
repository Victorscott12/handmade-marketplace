<?php

namespace Tests\Unit;

use App\Services\ShippingCalculator;
use PHPUnit\Framework\TestCase;

class ShippingCalculatorTest extends TestCase
{
    public function test_fee_rules(): void
    {
        $this->assertSame(30000, ShippingCalculator::fee(150000, 30000, 500000));    // dưới ngưỡng: tính phí
        $this->assertSame(30000, ShippingCalculator::fee(499999, 30000, 500000));
        $this->assertSame(0, ShippingCalculator::fee(500000, 30000, 500000));        // đúng ngưỡng: miễn phí
        $this->assertSame(0, ShippingCalculator::fee(1200000, 30000, 500000));
        $this->assertSame(0, ShippingCalculator::fee(0, 30000, 500000));             // đơn rỗng: không có phí
    }
}
