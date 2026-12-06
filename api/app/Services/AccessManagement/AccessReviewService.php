<?php

namespace App\Services\AccessManagement;

use App\Models\User;
use App\Models\PlatformAccessReview;
use App\Models\PlatformStaffProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AccessReviewService
{
    public const OPEN_STATUSES = [
        'pending',
        'in_progress',
    ];

    public const OUTCOMES = [
        'access_approved',
        'changes_required',
        'access_removal_required',
        'further_investigation',
    ];

    public function __construct(
        private readonly PermissionResolverService $resolver,
        private readonly PermissionRegistryService $registry,
        private readonly AccessAuditService $audit
    ) {
    }

    private function authorize(
        User $administrator,
        string $action
    ): void {
        abort_unless(
            config('access_management.enabled', false),
            403,
            'Access Management is disabled.'
        );

        Gate::forUser($administrator)->authorize(
            "platform.access.reviews.{$action}"
        );
    }

    private function describe(
        PlatformAccessReview $review
    ): array {
        $review->loadMissing([
            'user:id,name,email',
            'reviewer:id,name,email',
        ]);

        return [
            'id' => $review->id,
            'user_id' => $review->user_id,
            'employee' => $review->user,
            'reviewed_by' => $review->reviewed_by,
            'reviewer' => $review->reviewer,
            'status' => $review->status,
            'outcome' => $review->outcome,
            'roles_snapshot' => $review->roles_snapshot ?? [],
            'permissions_snapshot' =>
                $review->permissions_snapshot ?? [],
            'notes' => $review->notes,
            'due_at' => $review->due_at?->toIso8601String(),
            'completed_at' =>
                $review->completed_at?->toIso8601String(),
            'created_at' =>
                $review->created_at?->toIso8601String(),
            'updated_at' =>
                $review->updated_at?->toIso8601String(),
            'overdue' =>
                in_array(
                    $review->status,
                    self::OPEN_STATUSES,
                    true
                )
                && $review->due_at !== null
                && $review->due_at->isPast(),
        ];
    }

    private function snapshot(User $employee): array
    {
        $permissions = array_values(
            array_filter(
                $this->resolver->rolePermissions($employee),
                fn (string $permission) =>
                    $this->registry->isVerified($permission)
            )
        );

        sort($permissions);

        return [
            'roles_snapshot' =>
                $this->resolver->activeRoles($employee),
            'permissions_snapshot' => $permissions,
        ];
    }

    public function index(
        User $administrator,
        array $filters
    ): array {
        $this->authorize($administrator, 'view');

        $query = PlatformAccessReview::query()
            ->with([
                'user:id,name,email',
                'reviewer:id,name,email',
            ]);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->whereHas(
                'user',
                function ($user) use ($search) {
                    $user->where(function ($query) use ($search) {
                        $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
                }
            );
        }

        if (!empty($filters['overdue'])) {
            $query->overdue();
        }

        $reviews = $query
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 20);

        return [
            'data' => $reviews->getCollection()
                ->map(fn ($review) => $this->describe($review))
                ->values()
                ->all(),

            'statistics' => [
                'total' => PlatformAccessReview::count(),

                'pending' => PlatformAccessReview::query()
                    ->where('status', 'pending')
                    ->count(),

                'in_progress' => PlatformAccessReview::query()
                    ->where('status', 'in_progress')
                    ->count(),

                'completed' => PlatformAccessReview::query()
                    ->where('status', 'completed')
                    ->count(),

                'cancelled' => PlatformAccessReview::query()
                    ->where('status', 'cancelled')
                    ->count(),

                'overdue' => PlatformAccessReview::query()
                    ->overdue()
                    ->count(),
            ],

            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page' => $reviews->lastPage(),
                'per_page' => $reviews->perPage(),
                'total' => $reviews->total(),
            ],
        ];
    }

    public function show(
        User $administrator,
        int $reviewId
    ): array {
        $this->authorize($administrator, 'view');

        return $this->describe(
            PlatformAccessReview::findOrFail($reviewId)
        );
    }

    public function create(
        User $administrator,
        array $data
    ): array {
        $this->authorize($administrator, 'create');

        return DB::transaction(function () use (
            $administrator,
            $data
        ) {
            PlatformStaffProfile::query()
                ->where('user_id', $data['user_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $employee = User::query()
                ->whereKey($data['user_id'])
                ->where('role', 'staff')
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorize($administrator, 'create');

            $existing = PlatformAccessReview::query()
                ->where('user_id', $employee->id)
                ->whereIn('status', self::OPEN_STATUSES)
                ->exists();

            abort_if(
                $existing,
                409,
                'This employee already has an open access review.'
            );

            $review = new PlatformAccessReview();

            $review->forceFill([
                'user_id' => $employee->id,
                'reviewed_by' => null,
                'status' => 'pending',
                'outcome' => null,
                'notes' => $data['reason'],
                'due_at' => $data['due_at'],
                'completed_at' => null,
                ...$this->snapshot($employee),
            ])->save();

            $result = $this->describe($review);

            $this->audit->record(
                $administrator,
                'access_review.created',
                'access_review',
                $review->id,
                null,
                $result,
                $data['reason']
            );

            return $result;
        });
    }

    public function transition(
        User $administrator,
        int $reviewId,
        string $action,
        array $data
    ): array {
        $this->authorize($administrator, 'complete');

        return DB::transaction(function () use (
            $administrator,
            $reviewId,
            $action,
            $data
        ) {
            $review = PlatformAccessReview::query()
                ->lockForUpdate()
                ->findOrFail($reviewId);

            $this->authorize($administrator, 'complete');

            abort_unless(
                in_array(
                    $review->status,
                    self::OPEN_STATUSES,
                    true
                ),
                409,
                'This review is already closed.'
            );

            $before = $this->describe($review);

            if ($action === 'start') {
                abort_unless(
                    $review->status === 'pending',
                    409,
                    'This review has already started.'
                );

                $review->forceFill([
                    'status' => 'in_progress',
                    'reviewed_by' => $administrator->id,
                ]);
            } elseif ($action === 'complete') {
                abort_unless(
                    $review->status === 'in_progress',
                    409,
                    'Start the review before completing it.'
                );

                $employee = User::findOrFail($review->user_id);

                $review->forceFill([
                    'status' => 'completed',
                    'reviewed_by' => $administrator->id,
                    'outcome' => $data['outcome'],
                    'completed_at' => now(),
                    ...$this->snapshot($employee),
                ]);
            } elseif ($action === 'cancel') {
                $review->forceFill([
                    'status' => 'cancelled',
                    'reviewed_by' => $administrator->id,
                    'completed_at' => now(),
                ]);
            } else {
                abort(422, 'Invalid review action.');
            }

            $review->notes = $data['reason'];

            $review->save();

            $result = $this->describe($review->fresh());

            $this->audit->record(
                $administrator,
                "access_review.{$action}",
                'access_review',
                $review->id,
                $before,
                $result,
                $data['reason']
            );

            return $result;
        });
    }
}