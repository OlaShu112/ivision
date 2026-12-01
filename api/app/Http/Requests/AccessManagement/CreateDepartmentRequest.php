<?php

namespace App\Http\Requests\AccessManagement;

use Illuminate\Foundation\Http\FormRequest;

class CreateDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return config('access_management.enabled', false)
            && ($this->user()?->can(
                'platform.access.departments.create'
            ) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'code' => strtoupper(
                trim((string) $this->input('code'))
            ),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:150',
            ],

            'code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9_-]+$/',
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'parent_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:platform_departments,id',
            ],

            'manager_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:users,id',
            ],

            'reason' => [
                'required',
                'string',
                'min:5',
                'max:500',
            ],

            'status' => ['prohibited'],
            'slug' => ['prohibited'],
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
        ];
    }
}