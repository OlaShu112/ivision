<?php

namespace Tests\Unit\Domains;

use App\Services\Domains\DomainDiscountCalculationService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class DomainDiscountCalculationServiceTest extends TestCase
{
    public function test_percentage_discount(): void
    {
        $result = (new DomainDiscountCalculationService())
            ->calculate(1500, 'percentage', 2000);

        $this->assertSame(300, $result['discount_minor']);
        $this->assertSame(1200, $result['discounted_price_minor']);
    }

    public function test_fixed_discount(): void
    {
        $result = (new DomainDiscountCalculationService())
            ->calculate(1499, 'fixed', 200);

        $this->assertSame(1299, $result['discounted_price_minor']);
    }

    public function test_percentage_rounds_down(): void
    {
        $result = (new DomainDiscountCalculationService())
            ->calculate(1499, 'percentage', 1000);

        $this->assertSame(149, $result['discount_minor']);
        $this->assertSame(1350, $result['discounted_price_minor']);
    }

    public function test_full_percentage_discount_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new DomainDiscountCalculationService())
            ->calculate(1500, 'percentage', 10000);
    }

    public function test_excessive_fixed_discount_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new DomainDiscountCalculationService())
            ->calculate(1500, 'fixed', 1600);
    }

    public function test_negative_discount_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new DomainDiscountCalculationService())
            ->calculate(1500, 'fixed', -100);
    }

    public function test_zero_discount_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new DomainDiscountCalculationService())
            ->calculate(1500, 'fixed', 0);
    }

    public function test_unsupported_discount_type_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new DomainDiscountCalculationService())
            ->calculate(1500, 'unknown', 100);
    }
}
