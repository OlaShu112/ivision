<?php

declare(strict_types=1);

namespace App\Support\International;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber as ParsedPhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

final class PhoneNumber
{
    private static function utility(): PhoneNumberUtil
    {
        return PhoneNumberUtil::getInstance();
    }

    public static function parse(
        ?string $value,
        ?string $region = null
    ): ?ParsedPhoneNumber {
        $value = trim($value ?? '');

        if ($value === '') {
            return null;
        }

        $region = $region !== null
            ? strtoupper(trim($region))
            : null;

        try {
            return self::utility()->parse(
                $value,
                $region
            );
        } catch (NumberParseException) {
            return null;
        }
    }

    public static function isValid(
        mixed $value,
        ?string $region = null
    ): bool {
        if (!is_string($value)) {
            return false;
        }

        $number = self::parse($value, $region);

        return $number !== null
            && !$number->hasExtension()
            && self::utility()->isValidNumber($number);
    }

    public static function normalize(
        ?string $value,
        ?string $region = null
    ): ?string {
        $number = self::parse($value, $region);

        if (
            $number === null ||
            $number->hasExtension() ||
            !self::utility()->isValidNumber($number)
        ) {
            return null;
        }

        return self::utility()->format(
            $number,
            PhoneNumberFormat::E164
        );
    }

    public static function isE164(mixed $value): bool
    {
        if (
            !is_string($value) ||
            preg_match('/\A\+[1-9][0-9]{1,14}\z/', $value) !== 1
        ) {
            return false;
        }

        return self::normalize($value) === $value;
    }

    public static function country(
        string $value
    ): ?string {
        $number = self::parse($value);

        if (
            $number === null ||
            !self::utility()->isValidNumber($number)
        ) {
            return null;
        }

        $region = self::utility()
            ->getRegionCodeForNumber($number);

        return $region === '001'
            ? null
            : $region;
    }

    public static function dialCode(
        string $region
    ): ?string {
        $region = strtoupper(trim($region));

        $code = self::utility()
            ->getCountryCodeForRegion($region);

        return $code > 0
            ? '+' . $code
            : null;
    }

    public static function details(
        string $value,
        ?string $region = null
    ): ?array {
        $number = self::parse($value, $region);

        if (
            $number === null ||
            $number->hasExtension() ||
            !self::utility()->isValidNumber($number)
        ) {
            return null;
        }

        $utility = self::utility();

        $e164 = $utility->format(
            $number,
            PhoneNumberFormat::E164
        );

        return [
            'country' => self::country($e164),

            'dial_code' =>
                '+' . $number->getCountryCode(),

            'e164' => $e164,

            'international' => $utility->format(
                $number,
                PhoneNumberFormat::INTERNATIONAL
            ),

            'national' => $utility->format(
                $number,
                PhoneNumberFormat::NATIONAL
            ),

            'valid' => true,
        ];
    }
}
