<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

use Illuminate\Validation\Rules\Password;

class AcceptInvitationRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | Public Employee Onboarding Request
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        return config(
            'access_management.enabled',
            false
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validation Rules
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        return [

            'token' => [

                'required',

                'string',

                'size:64',

                'regex:/\A[a-f0-9]{64}\z/',

            ],

            'password' => [

                'required',

                'string',

                'confirmed',

                'max:72',

                Password::min(12)

                    ->letters()

                    ->mixedCase()

                    ->numbers()

                    ->symbols(),

                function (
                    string $attribute,
                    mixed $value,
                    \Closure $fail
                ): void {

                    if (
                        is_string($value)
                        && strlen($value) > 72
                    ) {

                        $fail(
                            'The password must not exceed 72 bytes.'
                        );

                    }
                },

            ],

            'password_confirmation' => [

                'required',

                'string',

                'max:72',

            ],

            'confirmed' => [

                'required',

                'accepted',

            ],

            'user_id' => [
                'prohibited',
            ],

            'email' => [
                'prohibited',
            ],

            'role' => [
                'prohibited',
            ],

            'status' => [
                'prohibited',
            ],

            'permissions' => [
                'prohibited',
            ],

            'mfa_required' => [
                'prohibited',
            ],

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validation Messages
    |--------------------------------------------------------------------------
    */

    public function messages(): array
    {
        return [

            'token.required' =>
                'An employee invitation token is required.',

            'token.regex' =>
                'The invitation token is invalid.',

            'token.size' =>
                'The invitation token is invalid.',

            'password.confirmed' =>
                'The passwords do not match.',

            'confirmed.accepted' =>
                'Please confirm that you wish to establish your employee account.',

        ];
    }
}