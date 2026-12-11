<?php

namespace Tests\Unit\Finance;

use App\Services\Finance\CommerceAccountingService;
use App\Services\Finance\PlatformTaxCalculationService;
use DomainException;
use PHPUnit\Framework\TestCase;

class CommerceAccountingServiceTest extends TestCase
{
    public function test_inclusive_vat_discount(): void
    {
        $tax = new PlatformTaxCalculationService();

        $original = $tax->calculate(
            1499, 1, 0, 2000, true
        );

        $discounted = $tax->calculate(
            1499, 1, 200, 2000, true
        );

        $result = (new CommerceAccountingService())
            ->reconcile($original, $discounted);

        $this->assertSame(1249, $result['subtotal_minor']);
        $this->assertSame(167, $result['discount_minor']);
        $this->assertSame(1082, $result['net_minor']);
        $this->assertSame(217, $result['tax_minor']);
        $this->assertSame(1299, $result['total_minor']);
    }

    public function test_no_vat(): void
    {
        $tax = new PlatformTaxCalculationService();

        $result = (new CommerceAccountingService())
            ->reconcile(
                $tax->calculate(1500, 1, 0, 0, false),
                $tax->calculate(1500, 1, 200, 0, false)
            );

        $this->assertSame(1500, $result['subtotal_minor']);
        $this->assertSame(200, $result['discount_minor']);
        $this->assertSame(0, $result['tax_minor']);
        $this->assertSame(1300, $result['total_minor']);
    }

    public function test_exclusive_vat(): void
    {
        $tax = new PlatformTaxCalculationService();

        $result = (new CommerceAccountingService())
            ->reconcile(
                $tax->calculate(1500, 1, 0, 2000, false),
                $tax->calculate(1500, 1, 200, 2000, false)
            );

        $this->assertSame(1500, $result['subtotal_minor']);
        $this->assertSame(200, $result['discount_minor']);
        $this->assertSame(260, $result['tax_minor']);
        $this->assertSame(1560, $result['total_minor']);
    }

    public function test_inconsistent_total_rejected(): void
    {
        $this->expectException(DomainException::class);

        (new CommerceAccountingService())->reconcile(
            [
                'net_minor' => 1500,
                'total_minor' => 1800,
            ],
            [
                'net_minor' => 1300,
                'tax_minor' => 260,
                'total_minor' => 2000,
            ]
        );
    }
}
