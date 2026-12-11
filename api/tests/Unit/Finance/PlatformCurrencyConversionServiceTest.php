<?php

namespace Tests\Unit\Finance;

use App\Services\Finance\PlatformCurrencyConversionService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PlatformCurrencyConversionServiceTest extends TestCase
{
    public function test_usd_to_gbp(): void
    {
        $result = (new PlatformCurrencyConversionService())
            ->convert(1200, 'USD', 'GBP', '0.79000000');

        $this->assertSame(
            948,
            $result['converted_amount_minor']
        );
    }

    public function test_eur_to_gbp(): void
    {
        $result = (new PlatformCurrencyConversionService())
            ->convert(1000, 'EUR', 'GBP', '0.85000000');

        $this->assertSame(
            850,
            $result['converted_amount_minor']
        );
    }

    public function test_gbp_identity_conversion(): void
    {
        $result = (new PlatformCurrencyConversionService())
            ->convert(1499, 'GBP', 'GBP', '1.00000000');

        $this->assertSame(
            1499,
            $result['converted_amount_minor']
        );
    }

    public function test_fractional_cost_rounds_up(): void
    {
        $result = (new PlatformCurrencyConversionService())
            ->convert(999, 'USD', 'GBP', '0.79000000');

        $this->assertSame(
            790,
            $result['converted_amount_minor']
        );
    }

    public function test_negative_amount_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new PlatformCurrencyConversionService())
            ->convert(-100, 'USD', 'GBP', '0.79');
    }

    public function test_zero_rate_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new PlatformCurrencyConversionService())
            ->convert(1000, 'USD', 'GBP', '0');
    }

    public function test_unsupported_currency_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new PlatformCurrencyConversionService())
            ->convert(1000, 'JPY', 'GBP', '0.005');
    }

    public function test_invalid_identity_rate_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new PlatformCurrencyConversionService())
            ->convert(1000, 'GBP', 'GBP', '0.90');
    }
}
