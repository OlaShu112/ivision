<?php

namespace App\Http\Controllers\Admin\Domains;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\DomainRegistrar;
use App\Models\DomainRegistrarCredential;
use App\Models\DomainExtension;
use App\Models\DomainPrice;
use App\Models\DomainPromotion;
use App\Services\Domains\DomainPermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DomainOverviewController extends Controller
{
    public function __invoke(
        Request $request,
        DomainPermissionService $permissions
    ): JsonResponse {
        $environment = config(
            'domains.environment',
            'sandbox'
        );

        abort_unless(
            in_array(
                $environment,
                ['sandbox', 'production'],
                true
            ),
            503,
            'Invalid domain environment.'
        );

        $domains = Domain::query()
            ->where('environment', $environment);

        $registrar = DomainRegistrar::query()
            ->where('code', config('domains.registrar'))
            ->first();

        $credentials = DomainRegistrarCredential::query()
            ->where(
                'domain_registrar_id',
                $registrar?->id
            )
            ->where('environment', $environment)
            ->first();

        return response()->json([
            'data' => [

                'environment' => $environment,

                'statistics' => [

                    'total_domains' =>
                        (clone $domains)->count(),

                    'active_domains' =>
                        (clone $domains)
                            ->where('status', 'active')
                            ->count(),

                    'pending_registrations' =>
                        (clone $domains)
                            ->where(
                                'status',
                                'pending_registration'
                            )
                            ->count(),

                    'expiring_domains' =>
                        (clone $domains)
                            ->where('status', 'active')
                            ->whereBetween('expires_at', [
                                now(),
                                now()->addDays(30),
                            ])
                            ->count(),

                    'expired_domains' =>
                        (clone $domains)
                            ->whereNotNull('expires_at')
                            ->where('expires_at', '<=', now())
                            ->count(),

                    'total_extensions' =>
                        DomainExtension::count(),

                    'active_extensions' =>
                        DomainExtension::where(
                            'is_active',
                            true
                        )->count(),

                    'pricing_records' =>
                        DomainPrice::where(
                            'environment',
                            $environment
                        )->count(),

                    'active_promotions' =>
                        DomainPromotion::query()
                            ->where('environment', $environment)
                            ->where('is_active', true)
                            ->where('starts_at', '<=', now())
                            ->where('ends_at', '>', now())
                            ->count(),

                    'revenue_minor' => null,

                ],

                'registrar' => [

                    'name' => $registrar?->name,

                    'enabled' =>
                        $registrar?->is_enabled ?? false,

                    'status' =>
                        $credentials?->status
                        ?? 'not_configured',

                    'verified' =>
                        $credentials?->verified_at !== null,

                    'active' =>
                        $credentials?->is_active ?? false,

                ],

                'capabilities' => [

                    'search_enabled' => false,
                    'checkout_enabled' => false,
                    'registration_enabled' => false,
                    'renewal_enabled' => false,
                    'publication_enabled' => false,

                ],

                'permissions' =>
                    $permissions->permissionsFor(
                        $request->user()
                    ),

                'generated_at' =>
                    now()->toIso8601String(),

            ],
        ])->header(
            'Cache-Control',
            'no-store, private'
        );
    }
}
