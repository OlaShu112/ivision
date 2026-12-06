<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

class EmployeeLoginRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Login Request
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Normalise Employee Email
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {

            $this->merge([

                'email' => strtolower(
                    trim($email)
                ),

            ]);

        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validation Rules
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        return [

            'email' => [

                'required',

                'string',

                'email',

                'max:255',

            ],

            'password' => [

                'required',

                'string',

                function (
                    string $attribute,
                    mixed $value,
                    \Closure $fail
                ): void {

                    if (!is_string($value)) {
                        return;
                    }

                    $maximumBytes = min(

                        72,

                        (int) config(
                            'employee_security.password.maximum_bytes',
                            72
                        )

                    );

                    if (

                        strlen($value) > $maximumBytes

                        || str_contains($value, "\0")

                    ) {

                        $fail(
                            'The supplied password is invalid.'
                        );

                    }

                },

            ],

            /*
            |--------------------------------------------------------------------------
            | Prevent Unauthorised Authentication Attributes
            |--------------------------------------------------------------------------
            */

            'user_id' => ['prohibited'],

            'employee_id' => ['prohibited'],

            'role' => ['prohibited'],

            'permissions' => ['prohibited'],

            'status' => ['prohibited'],

            'mfa_required' => ['prohibited'],

            'mfa_verified' => ['prohibited'],

            'email_verified_at' => ['prohibited'],

            'token' => ['prohibited'],

            'challenge_token' => ['prohibited'],

            'portal' => ['prohibited'],

            'is_admin' => ['prohibited'],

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

            'email.required' =>
                'Enter your employee email address.',

            'email.email' =>
                'Enter a valid email address.',

            'password.required' =>
                'Enter your password.',

        ];
    }
}