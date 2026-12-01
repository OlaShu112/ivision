<?php

namespace App\Services\Finance;

use App\Models\User;
use App\Services\WebsiteTemplatePurchaseService;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use LogicException;

final class WebsiteTemplateSettlementScope
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Trusted Settlement Execution Scope
    |--------------------------------------------------------------------------
    */

    private static ?WebsiteTemplateSettlementContext $activeContext = null;

    private static ?Connection $activeConnection = null;

    private static ?int $administratorId = null;

    private static ?string $activeStage = null;

    private const PERMISSION =
        'website_templates.purchases.reconcile';

    private const STAGES = [
        'invoice',
        'purchase',
        'financial',
        'license',
        'audit',
    ];

    /*
    |--------------------------------------------------------------------------
    | Execute Within An Authorised Settlement Scope
    |--------------------------------------------------------------------------
    */

    public static function run(
        WebsiteTemplateSettlementContext $context,
        User $administrator,
        Closure $callback
    ): mixed {
        if (self::$activeContext !== null) {
            throw new LogicException(
                'A website template settlement scope is already active.'
            );
        }

        if (DB::transactionLevel() !== 1) {
            throw new LogicException(
                'Settlement requires an outer database transaction.'
            );
        }

        $purchaseService = app(
            WebsiteTemplatePurchaseService::class
        );

        $purchaseService->assertTrustedSettlementContext(
            $context
        );

        if (
            $purchaseService->getTrustedSettlementAdministratorId(
                $context
            ) !== (int) $administrator->getKey()
        ) {
            throw ValidationException::withMessages([
                'administrator' =>
                    'The administrator does not own this settlement context.',
            ]);
        }

        Gate::forUser($administrator)->authorize(
            self::PERMISSION
        );

        if (
            $context->livemode !== false
            || config('website_templates.livemode', false) !== false
            || $purchaseService->getPaymentMode() !== false
        ) {
            throw new LogicException(
                'Only verified Stripe test settlements are supported.'
            );
        }

        self::$activeContext = $context;

        self::$activeConnection = DB::connection();

        self::$administratorId =
            (int) $administrator->getKey();

        try {
            return $callback();

        } finally {
            self::$activeContext = null;

            self::$activeConnection = null;

            self::$administratorId = null;

            self::$activeStage = null;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Active Settlement Scope
    |--------------------------------------------------------------------------
    */

    public static function assertActive(
        WebsiteTemplateSettlementContext $context
    ): void {
        if (
            self::$activeContext !== $context

            || self::$activeConnection === null

            || self::$activeConnection !== DB::connection()

            || DB::transactionLevel() < 1

            || self::$administratorId === null
        ) {
            throw new LogicException(
                'An authorised settlement execution scope is required.'
            );
        }

        $purchaseService = app(
            WebsiteTemplatePurchaseService::class
        );

        $purchaseService->assertTrustedSettlementContext(
            $context
        );

        if (
            $purchaseService->getTrustedSettlementAdministratorId(
                $context
            ) !== self::$administratorId
        ) {
            throw new LogicException(
                'Settlement administrator identity has changed.'
            );
        }

        $administrator = User::query()->findOrFail(
            self::$administratorId
        );

        Gate::forUser($administrator)->authorize(
            self::PERMISSION
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Execute A Specific Settlement Stage
    |--------------------------------------------------------------------------
    */

    public static function executeStage(
        WebsiteTemplateSettlementContext $context,
        string $stage,
        Closure $callback
    ): mixed {
        self::assertActive($context);

        if (!in_array($stage, self::STAGES, true)) {
            throw new LogicException(
                'Unsupported settlement execution stage.'
            );
        }

        if (self::$activeStage !== null) {
            throw new LogicException(
                'Nested settlement execution stages are prohibited.'
            );
        }

        self::$activeStage = $stage;

        try {
            $result = $callback();

            self::assertActive($context);

            return $result;

        } finally {
            self::$activeStage = null;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Require A Specific Settlement Stage
    |--------------------------------------------------------------------------
    */

    public static function assertStage(
        WebsiteTemplateSettlementContext $context,
        string $stage
    ): void {
        self::assertActive($context);

        if (self::$activeStage !== $stage) {
            throw new LogicException(
                "The authorised {$stage} settlement stage is required."
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Retrieve Active Context
    |--------------------------------------------------------------------------
    */

    public static function requireContext():
        WebsiteTemplateSettlementContext
    {
        if (self::$activeContext === null) {
            throw new LogicException(
                'No trusted settlement context is active.'
            );
        }

        self::assertActive(
            self::$activeContext
        );

        return self::$activeContext;
    }

    /*
    |--------------------------------------------------------------------------
    | Retrieve Trusted Administrator
    |--------------------------------------------------------------------------
    */

    public static function administratorId(
        WebsiteTemplateSettlementContext $context
    ): int {
        self::assertActive($context);

        return self::$administratorId;
    }

    /*
    |--------------------------------------------------------------------------
    | Read-Only Scope Status
    |--------------------------------------------------------------------------
    */

    public static function isActive(): bool
    {
        return self::$activeContext !== null;
    }
}