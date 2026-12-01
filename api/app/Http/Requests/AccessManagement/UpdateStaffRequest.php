<?php

namespace App\Http\Requests\AccessManagement;

class UpdateStaffRequest extends CreateStaffRequest
{
    public function authorize(): bool
    {
        return config(
            'access_management.enabled',
            false
        ) && (
            $this->user()?->can(
                'platform.access.users.update'
            ) ?? false
        );
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),

            'email' => ['prohibited'],

            'employee_reference' => ['prohibited'],

            'confirmed' => [
                'required',
                'accepted',
            ],
        ];
    }
}