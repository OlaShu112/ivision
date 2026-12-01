<?php

namespace Tests\Feature\International;

use App\Models\User;
use App\Models\Currency;
use App\Models\Country;
use App\Models\PlatformAdminPermission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use RuntimeException;

abstract class InternationalTestCase extends TestCase
{
    protected const BASE_URL = '/api/admin/international';

    private bool $transactionStarted = false;

    protected function setUp(): void
    {
        parent::setUp();

        /*
        |--------------------------------------------------------------------------
        | Database Safety
        |--------------------------------------------------------------------------
        */

        if (
            !app()->environment('testing')
            || DB::connection()->getDatabaseName()
                !== 'ivision_testing'
        ) {
            throw new RuntimeException(
                'International tests must run against ivision_testing.'
            );
        }

        DB::beginTransaction();

        $this->transactionStarted = true;

        /*
        |--------------------------------------------------------------------------
        | Register Routes For Testing
        |--------------------------------------------------------------------------
        |
        | The routes can be tested before registering
        | them in the main API route file.
        |
        */

        if (!Route::has('admin.international.overview')) {
            Route::middleware('api')
                ->prefix('api')
                ->group(
                    base_path(
                        'routes/platform-international.php'
                    )
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Disable Throttling For Functional Tests
        |--------------------------------------------------------------------------
        */

        $this->withoutMiddleware(
            \Illuminate\Routing\Middleware\ThrottleRequests::class
        );

        /*
        |--------------------------------------------------------------------------
        | Safe Testing Configuration
        |--------------------------------------------------------------------------
        */

        config([
            'currencies.default' => 'GBP',

            'currencies.reporting_currency' => 'GBP',

            'currencies.resolution.fallback_currency' =>
                'GBP',

            'currencies.exchange_rates.enabled' =>
                false,

            'currencies.exchange_rates.maximum_age_hours' =>
                24,

            'currencies.pricing.allow_automatic_conversion' =>
                false,

            'international.management.allow_payment_activation' =>
                false,

            'international.management.allow_registration_activation' =>
                false,

            'international.management.allow_manual_exchange_rates' =>
                true,
        ]);
    }

    protected function tearDown(): void
    {
        try {
            if ($this->transactionStarted) {
                DB::rollBack();

                $this->transactionStarted = false;
            }
        } finally {
            parent::tearDown();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Create Administrator
    |--------------------------------------------------------------------------
    */

    protected function administrator(
        array $permissions = []
    ): User {
        $user = User::factory()->create([
            'role' => 'admin',
        ]);

        foreach ($permissions as $permission) {
            $this->grantPermission(
                $user,
                $permission
            );
        }

        return $user;
    }

    protected function grantPermission(
        User $user,
        string $permission,
        array $attributes = []
    ): PlatformAdminPermission {
        return PlatformAdminPermission::query()
            ->create([
                'user_id' => $user->id,

                'permission' => $permission,

                'granted_by' => null,

                'granted_at' => now()->subMinute(),

                'expires_at' => null,

                ...$attributes,
            ]);
    }

    protected function authenticate(
        User $user
    ): void {
        Sanctum::actingAs($user);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Test Currency
    |--------------------------------------------------------------------------
    */

    protected function currency(
        string $code,
        array $attributes = []
    ): Currency {
        return Currency::updateOrCreate(
            ['code' => $code],
            [
                'name' => $code . ' Test Currency',

                'symbol' => $code,

                'decimal_places' => 2,

                'locale' => null,

                'is_active' => true,

                'payments_enabled' => false,

                'automatic_conversion_enabled' =>
                    false,

                'sort_order' => 0,

                ...$attributes,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Create Test Country
    |--------------------------------------------------------------------------
    */

    protected function country(
        string $code,
        Currency $currency,
        array $attributes = []
    ): Country {
        return Country::updateOrCreate(
            ['code' => $code],
            [
                'name' => $code . ' Test Country',

                'currency_id' => $currency->id,

                'region' => null,

                'locale' => null,

                'is_active' => true,

                'registration_enabled' => false,

                'payments_enabled' => false,

                ...$attributes,
            ]
        );
    }

    protected function uniqueReason(): string
    {
        return 'International test ' . Str::uuid();
    }
}