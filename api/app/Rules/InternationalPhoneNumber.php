<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\International\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class InternationalPhoneNumber implements ValidationRule
{
    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {
        if (!PhoneNumber::isE164($value)) {
            $fail(
                'The :attribute must be a valid international '
                . 'telephone number in E.164 format.'
            );
        }
    }
}
