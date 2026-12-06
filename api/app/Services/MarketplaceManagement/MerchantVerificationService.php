<?php

namespace App\Services\MarketplaceManagement;

use App\Models\User;
use App\Models\Store;
use App\Models\MarketplaceMerchantProfile;
use App\Models\MarketplaceMerchantVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MerchantVerificationService
{
    private const PREFIX =
        'marketplace.merchants.verification.';

    public function __construct(
        private readonly MarketplacePermissionService $permissions,
        private readonly MarketplaceAuditService $audit
    ) {
    }

    private function authorize(
        User $administrator,
        string $operation
    ): void {
        $this->permissions->authorize(
            $administrator,
            'marketplace.merchants.view'
        );

        $this->permissions->authorize(
            $administrator,
            self::PREFIX . $operation
        );
    }

    private function store(
        int $merchantId,
        bool $lock = false
    ): Store {
        $query = Store::query()
            ->where('user_id', $merchantId)
            ->where('is_main', false);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    private function profile(
        int $merchantId,
        bool $lock = false
    ): MarketplaceMerchantProfile {
        $query = MarketplaceMerchantProfile::query()
            ->where('user_id', $merchantId);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | Verification History
    |--------------------------------------------------------------------------
    */

    public function history(
        User $administrator,
        int $merchantId
    ): array {
        $this->authorize($administrator, 'view');

        $capabilities = [
            'can_submit' => $this->permissions->has(
                $administrator,
                self::PREFIX . 'submit'
            ),

            'can_review' => $this->permissions->has(
                $administrator,
                self::PREFIX . 'review'
            ),

            'can_approve_own_submission' => app(
                \App\Services\AccessManagement\SuperAdministratorService::class
            )->isSuperAdministrator($administrator),

            'administrator_id' => $administrator->id,
        ];


        $this->store($merchantId);

        $profile = MarketplaceMerchantProfile::query()
            ->where('user_id', $merchantId)
            ->first();

        if (!$profile) {
            return [
                'profile_initialised' => false,
                'capabilities' => $capabilities,
                'verification_status' => null,
                'verification_version' => null,
                'applications' => [],
                'pagination' => null,
            ];
        }

        $applications = $profile->verifications()
            ->orderByDesc('id')
            ->paginate(25);

        return [
            'profile_initialised' => true,
                'capabilities' => $capabilities,

            'verification_status' =>
                $profile->verification_status,

            'verification_version' =>
                $profile->verification_version,

            'applications' =>
                $applications->items(),

            'pagination' => [
                'current_page' =>
                    $applications->currentPage(),

                'last_page' =>
                    $applications->lastPage(),

                'total' =>
                    $applications->total(),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Verification Application Details
    |--------------------------------------------------------------------------
    */

    public function details(
        User $administrator,
        int $merchantId,
        int $applicationId
    ): array {
        $this->authorize($administrator, 'view');

        $this->store($merchantId);

        $profile = $this->profile($merchantId);

        $application = $profile->verifications()
            ->findOrFail($applicationId);

        return [
            'application' => $application,

            'submitted_information' =>
                $application->submitted_information,

            'review_notes' =>
                $application->review_notes,

            'rejection_reason' =>
                $application->rejection_reason,

            'verification_version' =>
                $profile->verification_version,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Submit Verification Application
    |--------------------------------------------------------------------------
    */

    public function submit(
        User $administrator,
        int $merchantId,
        array $data
    ): MarketplaceMerchantVerification {
        $this->authorize($administrator, 'submit');

        return DB::transaction(function () use (
            $administrator,
            $merchantId,
            $data
        ) {
            $store = $this->store($merchantId, true);

            $profile = $this->profile(
                $merchantId,
                true
            );

            abort_if(
                $profile->verification_version !==
                    (int) $data['verification_version'],
                409,
                'Merchant verification has changed. Refresh and retry.'
            );

            if (!in_array(
                $profile->verification_status,
                ['unverified', 'rejected'],
                true
            )) {
                throw ValidationException::withMessages([
                    'verification' =>
                        'This merchant cannot submit a new application.',
                ]);
            }

            if ($profile->verifications()->pending()->exists()) {
                throw ValidationException::withMessages([
                    'verification' =>
                        'A pending verification application already exists.',
                ]);
            }

            foreach ([
                'legal_business_name',
                'business_email',
                'country_code',
            ] as $field) {

                if (blank($profile->{$field})) {
                    throw ValidationException::withMessages([
                        $field =>
                            'Complete the merchant business profile first.',
                    ]);
                }
            }

            $application =
                new MarketplaceMerchantVerification();

            $application->fill([
                'merchant_profile_id' => $profile->id,

                'submitted_information' => $profile->only([
                    'legal_business_name',
                    'business_registration_number',
                    'business_email',
                    'business_phone',
                    'country_code',
                ]),
            ]);

            $application->forceFill([
                'status' => 'pending',
                'submitted_by' => $administrator->id,
                'submitted_at' => now(),
                'version' => 0,
            ]);

            $application->save();

            $previous = $profile->verification_status;

            $profile->forceFill([
                'verification_status' => 'pending',

                'verification_version' =>
                    $profile->verification_version + 1,
            ])->save();

            $this->audit->record(
                action: 'marketplace.merchant.verification_submitted',
                storeId: $store->id,
                userId: $administrator->id,
                entityType: 'merchant_verification',
                entityId: $application->id,
                metadata: [
                    'previous_status' => $previous,
                    'new_status' => 'pending',
                    'outcome' => 'success',
                    'source' => 'marketplace_administration',
                ]
            );

            return $application->refresh();

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Verification Decision
    |--------------------------------------------------------------------------
    */

    public function review(
        User $administrator,
        int $merchantId,
        int $applicationId,
        string $decision,
        array $data
    ): MarketplaceMerchantVerification {
        $this->authorize($administrator, 'review');

        abort_unless(
            in_array($decision, ['approved', 'rejected'], true),
            422,
            'Invalid verification decision.'
        );

        return DB::transaction(function () use (
            $administrator,
            $merchantId,
            $applicationId,
            $decision,
            $data
        ) {
            $store = $this->store($merchantId, true);

            $profile = $this->profile(
                $merchantId,
                true
            );

            $application = $profile->verifications()
                ->lockForUpdate()
                ->findOrFail($applicationId);

            abort_if(
                $profile->verification_version !==
                    (int) $data['verification_version'] ||
                $application->version !==
                    (int) $data['version'],
                409,
                'Verification information has changed. Refresh and retry.'
            );

            if (
                !$application->isPending() ||
                !$profile->isPendingVerification()
            ) {
                throw ValidationException::withMessages([
                    'verification' =>
                        'Only pending applications can be reviewed.',
                ]);
            }

            /*
             * Separation of duties:
             * the submitting administrator cannot
             * approve their own application.
             */

            abort_if(
                $decision === 'approved' &&
                (int) $application->submitted_by ===
                    (int) $administrator->id &&
                !app(
                    \App\Services\AccessManagement\SuperAdministratorService::class
                )->isSuperAdministrator($administrator),
                403,
                'A different administrator must approve this application.'
            );

            $reason = trim(
                (string) ($data['reason'] ?? '')
            );

            if (mb_strlen($reason) < 10) {
                throw ValidationException::withMessages([
                    'reason' =>
                        'A meaningful review reason is required.',
                ]);
            }

            $newStatus = $decision === 'approved'
                ? 'verified'
                : 'rejected';

            $application->forceFill([
                'status' => $decision,
                'reviewed_by' => $administrator->id,
                'reviewed_at' => now(),

                'review_notes' =>
                    $decision === 'approved'
                        ? $reason
                        : null,

                'rejection_reason' =>
                    $decision === 'rejected'
                        ? $reason
                        : null,

                'version' => $application->version + 1,
            ])->save();

            $profile->forceFill([
                'verification_status' => $newStatus,

                'verified_at' =>
                    $decision === 'approved'
                        ? now()
                        : null,

                'verified_by' =>
                    $decision === 'approved'
                        ? $administrator->id
                        : null,

                'verification_version' =>
                    $profile->verification_version + 1,
            ])->save();

            $this->audit->record(
                action: 'marketplace.merchant.verification_' . $decision,
                storeId: $store->id,
                userId: $administrator->id,
                entityType: 'merchant_verification',
                entityId: $application->id,
                metadata: [
                    'previous_status' => 'pending',
                    'new_status' => $newStatus,
                    'outcome' => 'success',
                    'source' => 'marketplace_administration',
                ]
            );

            return $application->refresh();

        }, 3);
    }
}
