<?php

namespace Tests\Unit\Finance;

use App\Services\Finance\PlatformTaxCalculationService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PlatformTaxCalculationServiceTest extends TestCase
{
    public function test_exclusive_tax(): void
    {
        $result = (new PlatformTaxCalculationService())
            ->calculate(1000, 1, 0, 2000, false);

        $this->assertSame(1000, $result['net_minor']);
        $this->assertSame(200, $result['tax_minor']);
        $this->assertSame(1200, $result['total_minor']);
    }

    public function test_inclusive_tax(): void
    {
        $result = (new PlatformTaxCalculationService())
            ->calculate(1200, 1, 0, 2000, true);

        $this->assertSame(1000, $result['net_minor']);
        $this->assertSame(200, $result['tax_minor']);
        $this->assertSame(1200, $result['total_minor']);
    }

    public function test_zero_rate(): void
    {
        $result = (new PlatformTaxCalculationService())
            ->calculate(1499, 1, 0, 0, true);

        $this->assertSame(1499, $result['net_minor']);
        $this->assertSame(0, $result['tax_minor']);
        $this->assertSame(1499, $result['total_minor']);
    }

    public function test_reduced_rate(): void
    {
        $result = (new PlatformTaxCalculationService())
            ->calculate(1000, 1, 0, 500, false);

        $this->assertSame(50, $result['tax_minor']);
        $this->assertSame(1050, $result['total_minor']);
    }

    public function test_discount_applied_before_tax(): void
    {
        $result = (new PlatformTaxCalculationService())
            ->calculate(1000, 1, 200, 2000, false);

        $this->assertSame(800, $result['net_minor']);
        $this->assertSame(160, $result['tax_minor']);
        $this->assertSame(960, $result['total_minor']);
    }

    public function test_inclusive_discount(): void
    {
        $result = (new PlatformTaxCalculationService())
            ->calculate(1200, 1, 600, 2000, true);

        $this->assertSame(500, $result['net_minor']);
        $this->assertSame(100, $result['tax_minor']);
        $this->assertSame(600, $result['total_minor']);
    }

    public function test_multiple_quantities(): void
    {
        $result = (new PlatformTaxCalculationService())
            ->calculate(1000, 3, 0, 2000, false);

        $this->assertSame(3000, $result['net_minor']);
        $this->assertSame(600, $result['tax_minor']);
        $this->assertSame(3600, $result['total_minor']);
    }

    public function test_rounding_to_nearest_penny(): void
    {
        $result = (new PlatformTaxCalculationService())
            ->calculate(1499, 1, 0, 2000, true);

        $this->assertSame(1249, $result['net_minor']);
        $this->assertSame(250, $result['tax_minor']);
        $this->assertSame(1499, $result['total_minor']);
    }

    public function test_negative_price_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new PlatformTaxCalculationService())
            ->calculate(-100, 1, 0, 2000, false);
    }

    public function test_excessive_discount_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new PlatformTaxCalculationService())
            ->calculate(1000, 1, 1001, 2000, false);
    }

    public function test_invalid_tax_rate_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new PlatformTaxCalculationService())
            ->calculate(1000, 1, 0, -1, false);
    }

    public function test_invalid_quantity_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new PlatformTaxCalculationService())
            ->calculate(1000, 0, 0, 2000, false);
    }
}
