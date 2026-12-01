<?php

namespace App\Http\Requests\AccessManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | Authorisation
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        return $this->user() !== null
            && config('access_management.enabled', false)
            && $this->user()->can(
                'platform.access.roles.update'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Prepare Validation
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        foreach (['name', 'reason'] as $field) {

            if (is_string($this->input($field))) {

                $this->merge([
                    $field => trim($this->input($field)),
                ]);
            }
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

            'name' => [
                'required',
                'string',
                'min:2',
                'max:150',
                Rule::unique('platform_roles', 'name')
                    ->ignore($this->route('role')),
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'department_id' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('platform_departments', 'id')
                    ->where('status', 'active'),
            ],

            'version' => [
                'required',
                'integer',
                'min:1',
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

            'slug' => [
                'prohibited',
            ],

            'scope' => [
                'prohibited',
            ],

            'status' => [
                'prohibited',
            ],

            'permissions' => [
                'prohibited',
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

        ];
    }

    public function messages(): array
    {
        return [

            'name.required' =>
                'Please enter a role name.',

            'name.unique' =>
                'A role with this name already exists.',

            'reason.required' =>
                'Please provide a reason for updating this role.',

            'confirmed.accepted' =>
                'Please confirm the role changes.',

        ];
    }
}