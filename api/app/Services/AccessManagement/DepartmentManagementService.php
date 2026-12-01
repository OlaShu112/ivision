<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformDepartment;
use App\Models\PlatformStaffProfile;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DepartmentManagementService
{
    private function authorize(
        User $administrator,
        string $action
    ): void {
        abort_unless(
            config('access_management.enabled', false),
            403
        );

        Gate::forUser($administrator)->authorize(
            'platform.access.departments.' . $action
        );
    }

    public function create(
        User $administrator,
        array $data
    ): PlatformDepartment {

        $this->authorize($administrator, 'create');

        return DB::transaction(function () use (
            $administrator,
            $data
        ) {
            $departments = PlatformDepartment::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $department = new PlatformDepartment();

            $department->status =
                PlatformDepartment::STATUS_ACTIVE;

            $department->created_by =
                $administrator->id;

            $this->apply(
                $department,
                $administrator,
                $data,
                $departments
            );

            return $department->fresh();

        }, 3);
    }

    public function update(
        User $administrator,
        PlatformDepartment $department,
        array $data
    ): PlatformDepartment {

        $this->authorize($administrator, 'update');

        return DB::transaction(function () use (
            $administrator,
            $department,
            $data
        ) {
            $departments = PlatformDepartment::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $department = $departments->firstWhere(
                'id',
                $department->id
            );

            abort_unless($department, 404);

            abort_if(
                $department->status ===
                    PlatformDepartment::STATUS_ARCHIVED,
                409,
                'Archived departments cannot be modified.'
            );

            $this->apply(
                $department,
                $administrator,
                $data,
                $departments
            );

            return $department->fresh();

        }, 3);
    }

    private function apply(
        PlatformDepartment $department,
        User $administrator,
        array $data,
        $departments
    ): void {

        $name = trim($data['name']);

        $code = strtoupper(trim($data['code']));

        $slug = $department->exists
            ? $department->slug
            : Str::slug($name);

        if ($slug === '') {
            throw ValidationException::withMessages([
                'name' => 'Enter a valid department name.',
            ]);
        }

        foreach ($departments as $existing) {

            if ($existing->id === $department->id) {
                continue;
            }

            if (
                strcasecmp($existing->name, $name) === 0 ||
                strcasecmp($existing->code, $code) === 0 ||
                $existing->slug === $slug
            ) {
                throw ValidationException::withMessages([
                    'name' =>
                        'The department name or code is already in use.',
                ]);
            }
        }

        $parentId = $data['parent_id'] ?? null;

        $visited = [];

        while ($parentId !== null) {

            $parentId = (int) $parentId;

            if (
                $parentId === (int) $department->id ||
                isset($visited[$parentId])
            ) {
                throw ValidationException::withMessages([
                    'parent_id' =>
                        'Circular department hierarchies are not permitted.',
                ]);
            }

            $visited[$parentId] = true;

            $parent = $departments->firstWhere(
                'id',
                $parentId
            );

            if (!$parent || !$parent->isActive()) {
                throw ValidationException::withMessages([
                    'parent_id' =>
                        'The parent department must be active.',
                ]);
            }

            $parentId = $parent->parent_id;
        }

        $managerId = $data['manager_id'] ?? null;

        if ($managerId !== null) {

            $manager = PlatformStaffProfile::query()
                ->where('user_id', $managerId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (!$manager) {
                throw ValidationException::withMessages([
                    'manager_id' =>
                        'Select an active platform employee.',
                ]);
            }
        }

        $department->name = $name;
        $department->code = $code;
        $department->slug = $slug;

        $department->description =
            $data['description'] ?? null;

        $department->parent_id =
            $data['parent_id'] ?? null;

        $department->manager_id = $managerId;

        $department->updated_by =
            $administrator->id;

        $department->save();
    }

    public function archive(
        User $administrator,
        PlatformDepartment $department
    ): PlatformDepartment {

        $this->authorize($administrator, 'archive');

        return DB::transaction(function () use (
            $administrator,
            $department
        ) {
            $department = PlatformDepartment::query()
                ->lockForUpdate()
                ->findOrFail($department->id);

            abort_if(
                $department->status === 'archived',
                409,
                'This department is already archived.'
            );

            abort_if(
                $department->staff()
                    ->where('status', '!=', 'archived')
                    ->exists(),
                409,
                'Reassign existing employees before archiving.'
            );

            abort_if(
                $department->roles()
                    ->where('status', '!=', 'archived')
                    ->exists(),
                409,
                'Reassign existing roles before archiving.'
            );

            abort_if(
                $department->children()
                    ->where('status', '!=', 'archived')
                    ->exists(),
                409,
                'Reassign child departments before archiving.'
            );

            $department->status = 'archived';

            $department->archived_at = now();

            $department->updated_by =
                $administrator->id;

            $department->save();

            return $department->fresh();

        }, 3);
    }
}