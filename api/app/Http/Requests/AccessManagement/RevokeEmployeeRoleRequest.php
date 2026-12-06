<?php

namespace App\Http\Requests\AccessManagement;

use Illuminate\Foundation\Http\FormRequest;

class RevokeEmployeeRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            'platform.access.users.revoke-roles'
        ) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {

            $this->merge([

                'reason' => trim(
                    $this->input('reason')
                ),

            ]);
        }
    }

    public function rules(): array
    {
        return [

            'reason' => [
                'required',
                'string',
                'min:5',
                'max:500',
            ],

            'user_id' => ['prohibited'],

            'role_id' => ['prohibited'],

            'assignment_id' => ['prohibited'],

            'revoked_by' => ['prohibited'],

            'revoked_at' => ['prohibited'],

        ];
    }
}