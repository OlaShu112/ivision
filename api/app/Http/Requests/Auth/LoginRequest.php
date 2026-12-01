<?php

namespace App\Http\Requests\Auth;

use App\Models\User;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    private const DUMMY_HASH =
        '$2y$12$h2mFYJXyCe1enuWLHnaWFuBtzxAtIsTn9CFiCUeAuZj9rNVNITjMa';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(
                trim((string) $this->input('email'))
            ),
        ]);
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email',
            ],

            'password' => [
                'required',
                'string',
            ],
        ];
    }

    public function authenticate(): User
    {
        $this->ensureIsNotRateLimited();

        $user = User::where(
            'email',
            $this->string('email')->toString()
        )->first();

        $valid = Hash::check(
            $this->string('password')->toString(),
            $user->password ?? self::DUMMY_HASH
        );

        /*
        |--------------------------------------------------------------------------
        | IVISION Employee Authentication Protection
        |--------------------------------------------------------------------------
        |
        | Employee accounts cannot authenticate through the existing
        | customer, seller or administrator login endpoints.
        |
        | Dedicated employee authentication will be implemented
        | with secure onboarding and multi-factor authentication.
        |
        */

        if (
            !$user ||
            !$valid ||
            $user->role === 'staff'
        ) {
            RateLimiter::hit(
                $this->throttleKey()
            );

            throw ValidationException::withMessages([
                'email' =>
                    'These credentials do not match our records.',
            ]);
        }

        RateLimiter::clear(
            $this->throttleKey()
        );

        return $user;
    }

    private function ensureIsNotRateLimited(): void
    {
        if (
            !RateLimiter::tooManyAttempts(
                $this->throttleKey(),
                self::MAX_ATTEMPTS
            )
        ) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn(
            $this->throttleKey()
        );

        throw ValidationException::withMessages([
            'email' =>
                "Too many login attempts. Please try again in {$seconds} seconds.",
        ]);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower(
                $this->string('email')->toString()
            )
            . '|'
            . $this->ip()
        );
    }
}