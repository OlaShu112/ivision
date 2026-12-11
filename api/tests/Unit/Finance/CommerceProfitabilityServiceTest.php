<?php

namespace Tests\Unit\Finance;

use App\Services\Finance\CommerceProfitabilityService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CommerceProfitabilityServiceTest extends TestCase
{
    public function test_profitable_sale(): void
    {
        $result = (new CommerceProfitabilityService())
            ->calculate(
                1499,
                250,
                948,
                150,
                20,
                1000
            );

        $this->assertSame(
            1249,
            $result['net_revenue_minor']
        );

        $this->assertSame(
            43,
            $result['estimated_payment_fee_minor']
        );

        $this->assertSame(
            258,
            $result['contribution_minor']
        );

        $this->assertTrue($result['approved']);
    }

    public function test_unprofitable_sale_rejected(): void
    {
        $result = (new CommerceProfitabilityService())
            ->calculate(
                1000,
                167,
                948,
                150,
                20,
                1000
            );

        $this->assertFalse($result['approved']);

        $this->assertLessThan(
            0,
            $result['contribution_minor']
        );
    }

    public function test_insufficient_margin_rejected(): void
    {
        $result = (new CommerceProfitabilityService())
            ->calculate(
                1000,
                0,
                950,
                0,
                0,
                1000
            );

        $this->assertFalse($result['approved']);
    }

    public function test_cost_buffer(): void
    {
        $result = (new CommerceProfitabilityService())
            ->calculate(
                2000,
                333,
                1000,
                150,
                20,
                1000,
                300
            );

        $this->assertSame(
            30,
            $result['cost_buffer_minor']
        );

        $this->assertSame(
            587,
            $result['contribution_minor']
        );
    }

    public function test_payment_fee_rounds_up(): void
    {
        $result = (new CommerceProfitabilityService())
            ->calculate(
                999,
                0,
                100,
                150,
                20,
                1000
            );

        $this->assertSame(
            35,
            $result['estimated_payment_fee_minor']
        );
    }

    public function test_negative_cost_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new CommerceProfitabilityService())
            ->calculate(
                1000,
                0,
                -100,
                150,
                20,
                1000
            );
    }

    public function test_invalid_tax_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new CommerceProfitabilityService())
            ->calculate(
                1000,
                1200,
                100,
                150,
                20,
                1000
            );
    }

    public function test_invalid_margin_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new CommerceProfitabilityService())
            ->calculate(
                1000,
                0,
                100,
                150,
                20,
                11000
            );
    }
}
