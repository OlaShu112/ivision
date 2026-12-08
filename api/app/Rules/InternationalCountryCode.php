<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\International\Country;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class InternationalCountryCode implements ValidationRule
{
    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {
        if (!Country::isValid($value)) {
            $fail(
                'The :attribute must be a valid '
                . 'two-letter country code.'
            );
        }
    }
}
