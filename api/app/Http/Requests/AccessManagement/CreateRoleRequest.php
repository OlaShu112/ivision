<?php

namespace App\Http\Requests\AccessManagement;

use App\Services\AccessManagement\PermissionRegistryService;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && config(
                'access_management.enabled',
                false
            )
            && $this->user()->can(
                'platform.access.roles.create'
            );
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {

            $this->merge([
                'name' => trim(
                    $this->input('name')
                ),
            ]);
        }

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
        $registry = app(
            PermissionRegistryService::class
        );

        return [

            'name' => [

                'required',

                'string',

                'min:2',

                'max:150',

                Rule::unique(
                    'platform_roles',
                    'name'
                ),

            ],

            'description' => [

                'nullable',

                'string',

                'max:2000',

            ],

            'scope' => [

                'required',

                Rule::in([
                    'platform',
                ]),

            ],

            'department_id' => [

                'nullable',

                'integer',

                Rule::exists(
                    'platform_departments',
                    'id'
                )->where(
                    'status',
                    'active'
                ),

            ],

            'status' => [

                'required',

                Rule::in([
                    'draft',
                ]),

            ],

            'permissions' => [

                'present',

                'array',

                'max:500',

            ],

            'permissions.*' => [

                'required',

                'string',

                'distinct',

                Rule::in(
                    $registry->assignableKeys()
                ),

            ],

            'reason' => [

                'required',

                'string',

                'min:5',

                'max:500',

            ],

            'is_system' => [
                'prohibited',
            ],

            'is_protected' => [
                'prohibited',
            ],

            'created_by' => [
                'prohibited',
            ],

            'updated_by' => [
                'prohibited',
            ],

            'version' => [
                'prohibited',
            ],

            'slug' => [
                'prohibited',
            ],

        ];
    }

    public function messages(): array
    {
        return [

            'name.required' =>
                'Please enter a role name.',

            'name.unique' =>
                'A role with this name already exists.',

            'scope.in' =>
                'Only platform access scope is currently supported.',

            'status.in' =>
                'New roles must initially be created as drafts.',

            'permissions.*.in' =>
                'One or more selected permissions are unavailable or protected.',

            'reason.required' =>
                'Please provide a reason for creating this role.',

        ];
    }
}