<?php

declare(strict_types=1);

namespace App\Support\International;

use Symfony\Component\Intl\Countries;

final class Country
{
    public static function normalize(?string $code): ?string
    {
        $code = strtoupper(trim($code ?? ''));

        return self::isValid($code)
            ? $code
            : null;
    }

    public static function isValid(mixed $code): bool
    {
        return is_string($code)
            && preg_match('/\A[A-Z]{2}\z/', $code) === 1
            && Countries::exists($code);
    }

    public static function name(
        string $code,
        string $locale = 'en'
    ): ?string {
        $code = self::normalize($code);

        return $code !== null
            ? Countries::getName($code, $locale)
            : null;
    }

    public static function all(
        string $locale = 'en'
    ): array {
        return Countries::getNames($locale);
    }
}
