<?php

namespace App\Http\Controllers\Admin\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainRegistrar;
use App\Models\DomainRegistrarCredential;
use App\Models\DomainAuditLog;
use App\Models\Domain;
use App\Services\Domains\Registrars\NamecheapApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DomainRegistrarActivationController extends Controller
{
    public function activate(
        Request $request,
        string $environment,
        NamecheapApiService $api
    ): JsonResponse {
        $validated = $request->validate([
            'credential_version' => [
                'required',
                'integer',
                'min:0',
            ],
            'confirmed' => [
                'required',
                'accepted',
            ],
        ]);

        $registrar = DomainRegistrar::query()
            ->where('code', 'namecheap')
            ->firstOrFail();

        $credential = DomainRegistrarCredential::query()
            ->where('domain_registrar_id', $registrar->id)
            ->where('environment', $environment)
            ->firstOrFail();

        abort_unless(
            $credential->status === 'verified'
                && $credential->verified_at,
            409,
            'Verify the registrar connection first.'
        );

        abort_if(
            $credential->credential_version
                !== (int) $validated['credential_version'],
            409,
            'Registrar configuration has changed.'
        );

        try {
            $api->balances($credential);
        } catch (RuntimeException $exception) {
            abort(
                422,
                'Registrar connectivity verification failed.'
            );
        }

        DB::transaction(function () use (
            $registrar,
            $credential,
            $request,
            $environment
        ) {
            $lockedRegistrar = DomainRegistrar::query()
                ->lockForUpdate()
                ->findOrFail($registrar->id);

            $locked = DomainRegistrarCredential::query()
                ->lockForUpdate()
                ->findOrFail($credential->id);

            abort_if(
                $locked->credential_version
                    !== $credential->credential_version
                    || $locked->status !== 'verified'
                    || !$locked->verified_at,
                409,
                'Registrar configuration changed.'
            );

            abort_if(
                Domain::query()
                    ->where(
                        'domain_registrar_id',
                        $registrar->id
                    )
                    ->where('environment', '!=', $environment)
                    ->whereIn('status', [
                        'active',
                        'pending_registration',
                    ])
                    ->exists(),
                409,
                'Existing domain operations prevent environment switching.'
            );

            DomainRegistrarCredential::query()
                ->where(
                    'domain_registrar_id',
                    $registrar->id
                )
                ->where('id', '!=', $locked->id)
                ->update([
                    'is_active' => false,
                    'updated_at' => now(),
                ]);

            $locked->forceFill([
                'is_active' => true,
                'verified_at' => now(),
                'updated_by' => $request->user()->id,
            ])->save();

            $lockedRegistrar->forceFill([
                'is_enabled' => true,
            ])->save();

            $audit = new DomainAuditLog();

            $audit->forceFill([
                'actor_id' => $request->user()->id,
                'action' => 'domains.registrar.activated',
                'entity_type' => 'domain_registrar_credential',
                'entity_id' => $locked->id,
                'metadata' => [
                    'environment' => $environment,
                    'credential_version' =>
                        $locked->credential_version,
                ],
                'created_at' => now(),
            ])->save();
        });

        return response()->json([
            'message' => ucfirst($environment)
                . ' registrar activated for read-only operations.',
            'data' => [
                'environment' => $environment,
                'is_active' => true,
                'registration_enabled' => false,
                'checkout_enabled' => false,
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function deactivate(
        Request $request,
        string $environment
    ): JsonResponse {
        DB::transaction(function () use (
            $request,
            $environment
        ) {
            $registrar = DomainRegistrar::query()
                ->where('code', 'namecheap')
                ->lockForUpdate()
                ->firstOrFail();

            $credential = DomainRegistrarCredential::query()
                ->where(
                    'domain_registrar_id',
                    $registrar->id
                )
                ->where('environment', $environment)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                Domain::query()
                    ->where(
                        'domain_registrar_id',
                        $registrar->id
                    )
                    ->where('environment', $environment)
                    ->whereIn('status', [
                        'active',
                        'pending_registration',
                    ])
                    ->exists(),
                409,
                'Existing domains prevent registrar deactivation.'
            );

            $credential->forceFill([
                'is_active' => false,
                'updated_by' => $request->user()->id,
            ])->save();

            $registrar->forceFill([
                'is_enabled' =>
                    DomainRegistrarCredential::query()
                        ->where(
                            'domain_registrar_id',
                            $registrar->id
                        )
                        ->where('is_active', true)
                        ->exists(),
            ])->save();

            $audit = new DomainAuditLog();

            $audit->forceFill([
                'actor_id' => $request->user()->id,
                'action' => 'domains.registrar.deactivated',
                'entity_type' => 'domain_registrar_credential',
                'entity_id' => $credential->id,
                'metadata' => [
                    'environment' => $environment,
                ],
                'created_at' => now(),
            ])->save();
        });

        return response()->json([
            'message' => 'Registrar environment deactivated.',
        ])->header('Cache-Control', 'no-store');
    }
}
