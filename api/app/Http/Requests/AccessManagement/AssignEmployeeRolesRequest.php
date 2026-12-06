<?php

namespace App\Http\Requests\AccessManagement;

use Illuminate\Foundation\Http\FormRequest;

class AssignEmployeeRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            'platform.access.users.assign-roles'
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

            'role_ids' => [
                'required',
                'array',
                'min:1',
                'max:50',
            ],

            'role_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:platform_roles,id',
            ],

            'expires_at' => [
                'nullable',
                'date',
                'after:now',
            ],

            'reason' => [
                'required',
                'string',
                'min:5',
                'max:500',
            ],

            'user_id' => ['prohibited'],

            'assigned_by' => ['prohibited'],

            'assigned_at' => ['prohibited'],

            'revoked_by' => ['prohibited'],

            'revoked_at' => ['prohibited'],

            'permissions' => ['prohibited'],

            'is_system' => ['prohibited'],

            'is_protected' => ['prohibited'],

        ];
    }
}