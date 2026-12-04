<?php

namespace Tests\Unit;

use App\Services\ShippingCalculator;
use PHPUnit\Framework\TestCase;

class ShippingCalculatorTest extends TestCase
{
    public function test_fee_rules(): void
    {
        $this->assertSame(30000, ShippingCalculator::fee(150000, 30000, 500000));    // below the threshold: fee applies
        $this->assertSame(30000, ShippingCalculator::fee(499999, 30000, 500000));
        $this->assertSame(0, ShippingCalculator::fee(500000, 30000, 500000));        // exactly at the threshold: free
        $this->assertSame(0, ShippingCalculator::fee(1200000, 30000, 500000));
        $this->assertSame(0, ShippingCalculator::fee(0, 30000, 500000));             // empty order: no fee
    }
}
