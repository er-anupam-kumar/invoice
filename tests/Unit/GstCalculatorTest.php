<?php

namespace Tests\Unit;

use App\Services\Billing\GstCalculator;
use PHPUnit\Framework\TestCase;

class GstCalculatorTest extends TestCase
{
    public function test_it_calculates_cgst_and_sgst_for_intra_state_transaction(): void
    {
        $result = (new GstCalculator())->calculate(
            [['quantity' => 2, 'rate' => 500, 'discount' => 100, 'gst_rate' => 18]],
            '27',
            '27',
        );

        $this->assertSame('900.00', $result['taxable']);
        $this->assertSame('81.00', $result['cgst']);
        $this->assertSame('81.00', $result['sgst']);
        $this->assertSame('0.00', $result['igst']);
        $this->assertSame('1062.00', $result['grand_total']);
    }

    public function test_it_calculates_igst_for_inter_state_transaction(): void
    {
        $result = (new GstCalculator())->calculate(
            [['quantity' => 1, 'rate' => 1000, 'discount' => 0, 'gst_rate' => 12]],
            '27',
            '29',
        );

        $this->assertSame('120.00', $result['igst']);
        $this->assertSame('1120.00', $result['grand_total']);
    }
}
