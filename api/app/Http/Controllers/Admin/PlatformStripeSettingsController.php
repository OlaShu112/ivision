<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformPaymentSetting;
use App\Services\Payments\PlatformStripeConnectionService;
use App\Services\Finance\FinancePermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PlatformStripeSettingsController extends Controller
{
    private function authorizeGateway(
        Request $request,
        FinancePermissionService $permissions
    ): void {

        $granted = $permissions->permissionsFor(
            $request->user()
        );

        abort_unless(
            in_array('finance.gateway.manage', $granted, true),
            403,
            'Payment gateway management permission required.'
        );

    }

    private function authorizeCredentialWrite(): void
    {
        abort_if(
            (bool) config('finance.default_livemode', false)
            || (bool) config(
                'finance.live_operations_enabled',
                false
            ),
            403,
            'Credential changes are restricted while live operations are enabled.'
        );
    }

    private function environment(Request $request): string
    {
        $environment = $request->query('environment', 'test');

        abort_unless(
            in_array($environment, ['test', 'live'], true),
            422,
            'Invalid Stripe environment.'
        );

        return $environment;
    }

    private function setting(
        string $environment
    ): PlatformPaymentSetting
    {
        return PlatformPaymentSetting::query()
            ->where('provider', 'stripe')
            ->where('environment', $environment)
            ->firstOrFail();
    }

    private function activationBlockers(
        PlatformPaymentSetting $setting
    ): array {
        $blockers = [];

        if (!$setting->verified_at || !$setting->stripe_account_id) {
            $blockers[] = 'Verify and save the Stripe account credentials.';
        }

        if (
            empty($setting->secret_key)
            || empty($setting->publishable_key)
        ) {
            $blockers[] = 'Configure both Stripe API keys.';
        }

        if (empty($setting->webhook_secret)) {
            $blockers[] = 'Configure the commerce webhook signing secret.';
        }

        if (empty($setting->subscription_webhook_secret)) {
            $blockers[] = 'Configure the subscription webhook signing secret.';
        }

        if (!$setting->webhook_verified_at) {
            $blockers[] = 'Commerce webhook delivery requires verification.';
        }

        if (!$setting->subscription_webhook_verified_at) {
            $blockers[] = 'Subscription webhook delivery requires verification.';
        }

        $blockers[] =
            'Payment account and historical transaction isolation require completion.';

        if ($setting->environment === 'live') {
            $blockers[] =
                'Live payment operations require explicit production approval.';
        }

        return $blockers;
    }

    private function snapshot(
        PlatformPaymentSetting $setting
    ): array {

        return [
            'provider' => $setting->provider,
            'environment' => $setting->environment,
            'currency' => $setting->currency,
            'status' => $setting->status,
            'active' => $setting->is_active,

            'runtime_environment' =>
                config('finance.default_livemode', false)
                    ? 'live'
                    : 'test',

            'live_operations_enabled' =>
                (bool) config(
                    'finance.live_operations_enabled',
                    false
                ),

             'activation_available' => false,

            'activation_blockers' =>
                $this->activationBlockers($setting),

            'subscription_webhook_secret_configured' =>
                !empty($setting->subscription_webhook_secret),

            'commerce_webhook_verified' =>
                $setting->webhook_verified_at !== null,

            'subscription_webhook_verified' =>
                $setting->subscription_webhook_verified_at !== null,
            'account_id' => $setting->stripe_account_id,
            'publishable_key_configured' =>
                !empty($setting->publishable_key),
            'secret_key_configured' =>
                !empty($setting->secret_key),
            'webhook_secret_configured' =>
                !empty($setting->webhook_secret),
            'credential_version' =>
                $setting->credential_version,
            'verified_at' =>
                $setting->verified_at?->toIso8601String(),
            'updated_at' =>
                $setting->updated_at?->toIso8601String(),
        ];
    }

    public function show(
        Request $request,
        FinancePermissionService $permissions
    ): JsonResponse {

        $this->authorizeGateway($request, $permissions);

        $environment = $this->environment($request);

        return response()->json([
            'data' => $this->snapshot($this->setting($environment)),
        ])->header('Cache-Control', 'no-store');
    }

    public function verify(
        Request $request,
        FinancePermissionService $permissions,
        PlatformStripeConnectionService $stripe
    ): JsonResponse {

        $this->authorizeGateway($request, $permissions);

        $environment = $this->environment($request);

        $this->authorizeCredentialWrite();

        $data = $request->validate([
            'secret_key' => [
                'required',
                'string',
                'max:512',
                'regex:/^sk_' . $environment . '_[A-Za-z0-9_]+$/',
            ],
        ]);

        try {
            $result = $stripe->verifyReplacement(
                $this->setting($environment),
                $data['secret_key']
            );
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => 'Stripe verification failed. '
                    . 'Check the selected environment key and account identity.',
            ], 422)->header('Cache-Control', 'no-store');
        }

        return response()->json([
            'data' => $result,
        ])->header('Cache-Control', 'no-store');
    }

    public function update(
        Request $request,
        FinancePermissionService $permissions,
        PlatformStripeConnectionService $stripe
    ): JsonResponse {

        $this->authorizeGateway($request, $permissions);

        $environment = $this->environment($request);

        $this->authorizeCredentialWrite();

        $data = $request->validate([
            'publishable_key' => [
                'required',
                'string',
                'max:512',
                'regex:/^pk_' . $environment . '_[A-Za-z0-9_]+$/',
            ],
            'secret_key' => [
                'required',
                'string',
                'max:512',
                'regex:/^sk_' . $environment . '_[A-Za-z0-9_]+$/',
            ],
            'webhook_secret' => [
                'required',
                'string',
                'max:512',
                'regex:/^whsec_[A-Za-z0-9_]+$/',
            ],
            'subscription_webhook_secret' => [
                'required',
                'string',
                'max:512',
                'regex:/^whsec_[A-Za-z0-9_]+$/',
                'different:webhook_secret',
            ],

            'credential_version' => [
                'required',
                'integer',
                'min:0',
            ],
            'is_active' => ['prohibited'],
            'environment' => ['prohibited'],
        ]);

        $setting = $this->setting($environment);

        abort_if(
            $setting->is_active,
            409,
            'Active credential rotation is not enabled yet.'
        );

        try {
            $verified = $stripe->verifyReplacement(
                $setting,
                $data['secret_key']
            );
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => 'Stripe credential verification failed.',
            ], 422)->header('Cache-Control', 'no-store');
        }

        $setting = DB::transaction(function () use (
            $setting,
            $data,
            $verified,
            $request
        ) {
            $locked = PlatformPaymentSetting::query()
                ->lockForUpdate()
                ->findOrFail($setting->id);

            abort_if(
                $locked->is_active
                || $locked->credential_version
                    !== (int) $data['credential_version'],
                409,
                'Configuration changed. Refresh and try again.'
            );

            $locked->publishable_key =
                $data['publishable_key'];

            $locked->secret_key =
                $data['secret_key'];

            $locked->webhook_secret =
                $data['webhook_secret'];

            $locked->subscription_webhook_secret =
                $data['subscription_webhook_secret'];

            $locked->webhook_verified_at = null;

            $locked->subscription_webhook_verified_at = null;

            $locked->stripe_account_id =
                $verified['account_id'];

            $locked->status = 'pending_activation';

            $locked->is_active = false;

            $locked->verified_at = now();

            $locked->credentials_rotated_at = now();

            $locked->credential_version =
                $locked->credential_version + 1;

            $locked->updated_by = $request->user()->id;

            $locked->save();

            app(\App\Services\AuditService::class)->record(

                action: 'finance.gateway.credentials.saved',

                userId: $request->user()->id,

                entityType: 'platform_payment_setting',

                entityId: $locked->id,

                metadata: [

                    'provider' => 'stripe',

                    'environment' => $locked->environment,

                    'stripe_account_id' =>
                        $locked->stripe_account_id,

                    'credential_version' =>
                        $locked->credential_version,

                    'runtime_active' => false,

                    'outcome' => 'success',
                ]
            );

            return $locked;
        });

        return response()->json([
            'message' =>
                'Stripe credentials saved securely. '
                . 'Runtime activation is pending.',
            'data' => $this->snapshot($setting),
        ])->header('Cache-Control', 'no-store');
    }
}
