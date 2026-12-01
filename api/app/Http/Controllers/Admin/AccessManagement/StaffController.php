<?php

namespace App\Http\Controllers\Admin\AccessManagement;

use App\Http\Controllers\Controller;

use App\Http\Requests\AccessManagement\CreateStaffRequest;
use App\Http\Requests\AccessManagement\UpdateStaffRequest;

use App\Models\PlatformStaffProfile;

use App\Services\AccessManagement\StaffManagementService;
use App\Services\AccessManagement\PermissionResolverService;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class StaffController extends Controller
{
    public function __construct(
        private readonly StaffManagementService $staff
    ) {
    }

    private function authorizeView(): void
    {
        abort_unless(
            config('access_management.enabled', false),
            403
        );

        Gate::authorize(
            'platform.access.users.view'
        );
    }

    public function index(
        Request $request
    ): JsonResponse {

        $this->authorizeView();

        $filters = $request->validate([
            'search' => 'nullable|string|max:150',

            'status' =>
                'nullable|in:invited,active,suspended,archived',

            'department_id' => 'nullable|integer|min:1',

            'page' => 'nullable|integer|min:1',

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = PlatformStaffProfile::query()
            ->whereHas(
                'user',
                fn ($query) =>
                    $query->where('role', 'staff')
            );

        if (!empty($filters['search'])) {

            $search = $filters['search'];

            $query->where(function ($query) use ($search) {

                $query
                    ->where(
                        'first_name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'last_name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'employee_reference',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhereHas(
                        'user',
                        fn ($query) =>
                            $query->where(
                                'email',
                                'like',
                                "%{$search}%"
                            )
                    );
            });
        }

        if (!empty($filters['status'])) {

            $query->where(
                'status',
                $filters['status']
            );
        }

        if (!empty($filters['department_id'])) {

            $query->where(
                'department_id',
                $filters['department_id']
            );
        }

        $employees = $query
            ->orderBy('last_name')
            ->orderBy('id')
            ->paginate(
                $filters['per_page'] ?? 25
            );

        return response()->json([
            'data' => $employees->getCollection()
                ->map(
                    fn ($employee) =>
                        $this->staff->describe($employee)
                )->values(),

            'meta' => [
                'current_page' => $employees->currentPage(),

                'last_page' => $employees->lastPage(),

                'per_page' => $employees->perPage(),

                'total' => $employees->total(),

                'provisioning_enabled' => config(
                    'access_management.staff_provisioning_enabled',
                    false
                ),

                'staff_access_enabled' => config(
                    'access_management.staff_access_enabled',
                    false
                ),
            ],
        ]);
    }

    public function show(
        int $user
    ): JsonResponse {

        $this->authorizeView();

        return response()->json([
            'data' => $this->staff->describe(
                $this->staff->find($user)
            ),
        ]);
    }

    public function store(
        CreateStaffRequest $request
    ): JsonResponse {

        $staff = $this->staff->create(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' =>
                'Employee record created. Secure onboarding is pending.',

            'data' => $this->staff->describe($staff),
        ], 201);
    }

    public function update(
        UpdateStaffRequest $request,
        int $user
    ): JsonResponse {

        $staff = $this->staff->update(
            $request->user(),
            $user,
            $request->validated()
        );

        return response()->json([
            'message' => 'Employee updated successfully.',

            'data' => $this->staff->describe($staff),
        ]);
    }

    public function suspend(
        Request $request,
        int $user
    ): JsonResponse {

        return $this->changeStatus(
            $request,
            $user,
            'suspend'
        );
    }

    public function archive(
        Request $request,
        int $user
    ): JsonResponse {

        return $this->changeStatus(
            $request,
            $user,
            'archive'
        );
    }

    private function changeStatus(
        Request $request,
        int $user,
        string $action
    ): JsonResponse {

        $data = $request->validate([
            'reason' => 'required|string|min:5|max:500',

            'confirmed' => 'required|accepted',
        ]);

        $staff = $this->staff->changeStatus(
            $request->user(),
            $user,
            $action,
            trim($data['reason'])
        );

        return response()->json([
            'message' => 'Employee status updated.',

            'data' => $this->staff->describe($staff),
        ]);
    }

    public function permissions(
        int $user,
        PermissionResolverService $resolver
    ): JsonResponse {

        $this->authorizeView();

        Gate::authorize(
            'platform.access.permissions.view'
        );

        $staff = $this->staff->find($user);

        return response()->json([
            'data' => $resolver->summary(
                $staff->user
            ),
        ]);
    }

    public function activity(
        Request $request,
        int $user
    ): JsonResponse {

        $this->authorizeView();

        Gate::authorize(
            'platform.access.audit.view'
        );

        $this->staff->find($user);

        $filters = $request->validate([
            'page' => 'nullable|integer|min:1',

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $activity = DB::table('platform_access_audits')
            ->where('subject_type', 'staff')
            ->where('subject_id', $user)
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 25);

        return response()->json([
            'data' => $activity->items(),

            'meta' => [
                'current_page' => $activity->currentPage(),

                'last_page' => $activity->lastPage(),

                'per_page' => $activity->perPage(),

                'total' => $activity->total(),
            ],
        ]);
    }
}