<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmMfaRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | IVISION MFA Enrolment Confirmation
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [

            'challenge_token' => [

                'required',

                'string',

                'regex:/\A[a-f0-9]{64,128}\z/',

            ],

            'code' => [

                'required',

                'string',

                'regex:/\A[0-9]{6}\z/',

            ],

            'user_id' => ['prohibited'],

            'employee_id' => ['prohibited'],

            'secret' => ['prohibited'],

            'role' => ['prohibited'],

            'permissions' => ['prohibited'],

            'mfa_verified' => ['prohibited'],

            'confirmed_at' => ['prohibited'],

            'recovery_codes' => ['prohibited'],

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
                'Enter your authenticator security code.',

            'code.regex' =>
                'Enter a valid six-digit security code.',

        ];
    }
}