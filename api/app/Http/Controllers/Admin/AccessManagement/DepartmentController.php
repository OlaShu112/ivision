<?php

namespace App\Http\Controllers\Admin\AccessManagement;

use App\Http\Controllers\Controller;

use App\Http\Requests\AccessManagement\CreateDepartmentRequest;
use App\Http\Requests\AccessManagement\UpdateDepartmentRequest;

use App\Models\PlatformDepartment;

use App\Services\AccessManagement\DepartmentManagementService;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DepartmentController extends Controller
{
    public function __construct(
        private readonly DepartmentManagementService $departments
    ) {
    }

    private function authorizeView(): void
    {
        abort_unless(
            config('access_management.enabled', false),
            403
        );

        Gate::authorize(
            'platform.access.departments.view'
        );
    }

    private function describe(
        PlatformDepartment $department
    ): array {

        $department->loadMissing([
            'parent:id,name,code',
            'manager:id,name,email',
        ]);

        return [
            'id' => $department->id,
            'name' => $department->name,
            'slug' => $department->slug,
            'code' => $department->code,
            'description' => $department->description,
            'status' => $department->status,
            'parent_id' => $department->parent_id,
            'manager_id' => $department->manager_id,
            'parent' => $department->parent,
            'manager' => $department->manager,

            'staff_count' =>
                $department->staff()->count(),

            'roles_count' =>
                $department->roles()->count(),

            'children_count' =>
                $department->children()->count(),

            'created_at' => $department->created_at,
            'updated_at' => $department->updated_at,
            'archived_at' => $department->archived_at,
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorizeView();

        $filters = $request->validate([
            'search' => 'nullable|string|max:150',
            'status' => 'nullable|in:active,inactive,archived',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = PlatformDepartment::query()
            ->with([
                'parent:id,name,code',
                'manager:id,name,email',
            ]);

        if (!empty($filters['search'])) {

            $search = $filters['search'];

            $query->where(function ($query) use ($search) {

                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $departments = $query
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 25);

        return response()->json([
            'data' => $departments->getCollection()
                ->map(fn ($department) =>
                    $this->describe($department)
                )->values(),

            'meta' => [
                'current_page' => $departments->currentPage(),
                'last_page' => $departments->lastPage(),
                'per_page' => $departments->perPage(),
                'total' => $departments->total(),
            ],
        ]);
    }

    public function show(
        PlatformDepartment $department
    ): JsonResponse {

        $this->authorizeView();

        return response()->json([
            'data' => $this->describe($department),
        ]);
    }

    public function store(
        CreateDepartmentRequest $request
    ): JsonResponse {

        $department = $this->departments->create(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Department created successfully.',
            'data' => $this->describe($department),
        ], 201);
    }

    public function update(
        UpdateDepartmentRequest $request,
        PlatformDepartment $department
    ): JsonResponse {

        $department = $this->departments->update(
            $request->user(),
            $department,
            $request->validated()
        );

        return response()->json([
            'message' => 'Department updated successfully.',
            'data' => $this->describe($department),
        ]);
    }

    public function archive(
        Request $request,
        PlatformDepartment $department
    ): JsonResponse {

        abort_unless(
            config('access_management.enabled', false),
            403
        );

        Gate::authorize(
            'platform.access.departments.archive'
        );

        $request->validate([
            'reason' => 'required|string|min:5|max:500',
            'confirmed' => 'required|accepted',
        ]);

        $department = $this->departments->archive(
            $request->user(),
            $department
        );

        return response()->json([
            'message' => 'Department archived successfully.',
            'data' => $this->describe($department),
        ]);
    }
}