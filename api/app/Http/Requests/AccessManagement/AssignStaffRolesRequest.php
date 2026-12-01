<?php

namespace App\Http\Requests\AccessManagement;

use Illuminate\Foundation\Http\FormRequest;

class AssignStaffRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return config(
            'access_management.enabled',
            false
        ) && (
            $this->user()?->can(
                'platform.access.users.assign-roles'
            ) ?? false
        );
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
                'min:1',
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

            'confirmed' => [
                'required',
                'accepted',
            ],
        ];
    }
}