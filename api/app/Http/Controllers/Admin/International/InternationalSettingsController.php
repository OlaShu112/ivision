<?php

namespace App\Http\Controllers\Admin\International;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Country;
use App\Services\Currency\InternationalPermissionService;
use App\Services\Currency\InternationalSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InternationalSettingsController extends Controller
{
    public function __construct(
        private readonly InternationalPermissionService $permissions,

        private readonly InternationalSettingsService $settings
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | International Settings
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request
    ): JsonResponse {
        $administrator = $request->user();

        return response()->json([
            'data' => [

                /*
                 * Platform currencies.
                 */

                'currencies' => [
                    'default_currency' => strtoupper(
                        config('currencies.default', 'GBP')
                    ),

                    'reporting_currency' => strtoupper(
                        config(
                            'currencies.reporting_currency',
                            'GBP'
                        )
                    ),

                    'fallback_currency' => strtoupper(
                        config(
                            'currencies.resolution.fallback_currency',
                            'GBP'
                        )
                    ),

                    'active_currencies' =>
                        Currency::active()->count(),

                    'payment_currencies' =>
                        Currency::paymentEnabled()
                            ->orderBy('code')
                            ->pluck('code')
                            ->values(),

                    'conversion_currencies' =>
                        Currency::conversionEnabled()
                            ->orderBy('code')
                            ->pluck('code')
                            ->values(),
                ],

                /*
                 * Global currency coverage.
                 */

                'global' => [
                    'enabled' => (bool) config(
                        'currencies.global.enabled',
                        true
                    ),

                    'dataset' => config(
                        'currencies.global.dataset',
                        'unicode-cldr'
                    ),

                    'total_countries' =>
                        Country::count(),

                    'total_currencies' =>
                        Currency::count(),

                    'active_countries' =>
                        Country::active()->count(),

                    'registration_countries' =>
                        Country::registrationEnabled()
                            ->count(),

                    'payment_countries' =>
                        Country::paymentEnabled()
                            ->count(),
                ],

                /*
                 * Geographical currency resolution.
                 */

                'resolution' => [
                    'allow_manual_selection' =>
                        (bool) config(
                            'currencies.resolution.allow_manual_selection',
                            true
                        ),

                    'use_business_country' =>
                        (bool) config(
                            'currencies.resolution.use_business_country',
                            true
                        ),

                    'use_ip_geolocation' =>
                        (bool) config(
                            'currencies.resolution.use_ip_geolocation',
                            false
                        ),

                    'use_browser_locale' =>
                        (bool) config(
                            'currencies.resolution.use_browser_locale',
                            true
                        ),

                    'fallback_currency' =>
                        config(
                            'currencies.resolution.fallback_currency',
                            'GBP'
                        ),
                ],

                /*
                 * Exchange rate configuration.
                 */

                'exchange_rates' => [
                    'enabled' => (bool) config(
                        'currencies.exchange_rates.enabled',
                        false
                    ),

                    'provider' => config(
                        'currencies.exchange_rates.provider',
                        'manual'
                    ),

                    'cache_minutes' => (int) config(
                        'currencies.exchange_rates.cache_minutes',
                        60
                    ),

                    'maximum_age_hours' => (int) config(
                        'currencies.exchange_rates.maximum_age_hours',
                        24
                    ),

                    'allow_manual_exchange_rates' =>
                        (bool) config(
                            'international.management.allow_manual_exchange_rates',
                            false
                        ),
                ],

                /*
                 * Regional pricing configuration.
                 */

                'pricing' => [
                    'allow_regional_overrides' =>
                        (bool) config(
                            'currencies.pricing.allow_regional_overrides',
                            true
                        ),

                    'allow_automatic_conversion' =>
                        (bool) config(
                            'currencies.pricing.allow_automatic_conversion',
                            false
                        ),

                    'quote_expiry_minutes' =>
                        (int) config(
                            'currencies.pricing.quote_expiry_minutes',
                            30
                        ),

                    'preserve_existing_agreements' =>
                        (bool) config(
                            'currencies.pricing.preserve_existing_agreements',
                            true
                        ),
                ],

                /*
                 * Market activation restrictions.
                 */

                'management' => [
                    'allow_payment_activation' =>
                        (bool) config(
                            'international.management.allow_payment_activation',
                            false
                        ),

                    'allow_registration_activation' =>
                        (bool) config(
                            'international.management.allow_registration_activation',
                            false
                        ),
                ],

                /*
                 * Implemented security policies.
                 */

                'security' => [
                    'protect_default_currency' => true,

                    'protect_reporting_currency' => true,

                    'protect_fallback_currency' => true,

                    'allow_currency_deletion' => false,

                    'allow_country_deletion' => false,

                    'allow_exchange_rate_deletion' => false,

                    'allow_exchange_rate_overwrite' => false,

                    'require_exchange_rate_source' => true,

                    'require_change_reason' => true,

                    'audit_configuration_changes' => true,
                ],

                /*
                 * Administrator capabilities.
                 */

                'permissions' => [
                    'can_view_settings' =>
                        $this->permissions->hasPermission(
                            $administrator,
                            'international.settings.view'
                        ),

                    'has_manage_settings_permission' =>
                        $this->permissions->hasPermission(
                            $administrator,
                            'international.settings.manage'
                        ),

                    'can_manage_currencies' =>
                        $this->permissions->hasPermission(
                            $administrator,
                            'international.currencies.manage'
                        ),

                    'can_manage_countries' =>
                        $this->permissions->hasPermission(
                            $administrator,
                            'international.countries.manage'
                        ),

                    'can_manage_exchange_rates' =>
                        $this->permissions->hasPermission(
                            $administrator,
                            'international.exchange_rates.manage'
                        ),

                    'can_view_audit' =>
                        $this->permissions->hasPermission(
                            $administrator,
                            'international.audit.view'
                        ),
                ],
            ],

            'meta' => [
                'configuration_source' =>
                    'database_with_configuration_defaults',

                'settings_editable' =>
                    $this->permissions->hasPermission(
                        $administrator,
                        'international.settings.manage'
                    ),

                'editable_fields' =>
                    $this->settings->editableSettings(),

                'generated_at' =>
                    now()->toIso8601String(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Update International Settings
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request
    ): JsonResponse {
        $settings = $this->settings->update(
            $request->user(),
            $request->all()
        );

        return response()->json([
            'message' =>
                'International settings updated successfully.',

            'data' =>
                $settings,

            'meta' => [
                'configuration_source' =>
                    'database_with_configuration_defaults',

                'updated_at' =>
                    now()->toIso8601String(),
            ],
        ]);
    }
}