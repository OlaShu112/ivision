<?php

namespace App\Http\Requests\AccessManagement;

use App\Models\PlatformStaffProfile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return config(
            'access_management.enabled',
            false
        ) && (
            $this->user()?->can(
                'platform.access.users.create'
            ) ?? false
        );
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(
                trim((string) $this->input('email'))
            ),

            'employee_reference' => strtoupper(
                trim((string) $this->input('employee_reference'))
            ),

            'first_name' => trim(
                (string) $this->input('first_name')
            ),

            'last_name' => trim(
                (string) $this->input('last_name')
            ),

            'reason' => trim(
                (string) $this->input('reason')
            ),
        ]);
    }

    public function rules(): array
    {
        return [
            'first_name' => [
                'required',
                'string',
                'max:100',
            ],

            'last_name' => [
                'required',
                'string',
                'max:100',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'employee_reference' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                'unique:platform_staff_profiles,employee_reference',
            ],

            'job_title' => [
                'required',
                'string',
                'max:150',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'department_id' => [
                'nullable',
                'integer',
                Rule::exists(
                    'platform_departments',
                    'id'
                )->where('status', 'active'),
            ],

            'employment_type' => [
                'required',
                Rule::in(
                    PlatformStaffProfile::EMPLOYMENT_TYPES
                ),
            ],

            'start_date' => [
                'required',
                'date_format:Y-m-d',
            ],

            'end_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:start_date',
            ],

            'reason' => [
                'required',
                'string',
                'min:5',
                'max:500',
            ],

            'role' => ['prohibited'],

            'password' => ['prohibited'],

            'status' => ['prohibited'],

            'user_id' => ['prohibited'],

            'mfa_required' => ['prohibited'],

            'role_ids' => ['prohibited'],

            'email_verified_at' => ['prohibited'],
        ];
    }
}