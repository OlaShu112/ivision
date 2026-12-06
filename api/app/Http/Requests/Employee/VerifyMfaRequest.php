<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyMfaRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee MFA Verification
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (!$this->has('method')) {

            $this->merge([

                'method' => 'totp',

            ]);

        }
    }

    public function rules(): array
    {
        return [

            'challenge_token' => [

                'required',

                'string',

                'regex:/\A[a-f0-9]{64,128}\z/',

            ],

            'method' => [

                'required',

                'string',

                Rule::in([
                    'totp',
                    'recovery',
                ]),

            ],

            'code' => [

                'required',

                'string',

                'max:23',

                function (
                    string $attribute,
                    mixed $value,
                    \Closure $fail
                ): void {

                    if (!is_string($value)) {

                        return;

                    }

                    if (
                        $this->input('method') === 'recovery'
                    ) {

                        $normalised = strtoupper(

                            str_replace(
                                '-',
                                '',
                                trim($value)
                            )

                        );

                        if (
                            !preg_match(
                                '/\A[A-F0-9]{20}\z/',
                                $normalised
                            )
                        ) {

                            $fail(
                                'Enter a valid emergency recovery code.'
                            );

                        }

                        return;

                    }

                    if (
                        !preg_match(
                            '/\A[0-9]{6}\z/',
                            $value
                        )
                    ) {

                        $fail(
                            'Enter a valid six-digit authenticator code.'
                        );

                    }

                },

            ],

            'user_id' => ['prohibited'],

            'employee_id' => ['prohibited'],

            'role' => ['prohibited'],

            'permissions' => ['prohibited'],

            'secret' => ['prohibited'],

            'mfa_verified' => ['prohibited'],

            'session_id' => ['prohibited'],

            'authenticated' => ['prohibited'],

        ];
    }

    public function messages(): array
    {
        return [

            'challenge_token.required' =>
                'Your authentication challenge is missing.',

            'challenge_token.regex' =>
                'Your authentication challenge is invalid.',

            'code.required' =>
                'Enter your security verification code.',

            'method.in' =>
                'Select a valid verification method.',

        ];
    }
}