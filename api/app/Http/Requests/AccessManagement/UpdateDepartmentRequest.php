<?php

namespace App\Http\Requests\AccessManagement;

class UpdateDepartmentRequest extends CreateDepartmentRequest
{
    public function authorize(): bool
    {
        return config('access_management.enabled', false)
            && ($this->user()?->can(
                'platform.access.departments.update'
            ) ?? false);
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),

            'confirmed' => [
                'required',
                'accepted',
            ],
        ];
    }
}