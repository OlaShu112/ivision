<?php

namespace App\Http\Controllers\Admin\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainRegistrar;
use App\Models\DomainRegistrarCredential;
use App\Models\DomainAuditLog;
use App\Services\Domains\Registrars\NamecheapApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DomainRegistrarConnectionController extends Controller
{
    private function credential(
        string $environment
    ): DomainRegistrarCredential {
        abort_unless(
            in_array(
                $environment,
                ['sandbox', 'production'],
                true
            ),
            404
        );

        $registrar = DomainRegistrar::query()
            ->where('code', 'namecheap')
            ->firstOrFail();

        return DomainRegistrarCredential::query()
            ->where(
                'domain_registrar_id',
                $registrar->id
            )
            ->where('environment', $environment)
            ->firstOrFail();
    }

    public function verify(
        Request $request,
        string $environment,
        NamecheapApiService $api
    ): JsonResponse {
        $credential = $this->credential($environment);

        $version = $credential->credential_version;

        try {
            $balance = $api->balances($credential);

        } catch (RuntimeException $exception) {
            return response()->json([
                'message' =>
                    'Namecheap verification failed. '
                    . 'Check your credentials and '
                    . 'whitelisted IPv4 address.',
            ], 422);
        }

        DB::transaction(function () use (
            $credential,
            $version,
            $request,
            $environment
        ) {
            $locked = DomainRegistrarCredential::query()
                ->lockForUpdate()
                ->findOrFail($credential->id);

            abort_if(
                $locked->credential_version !== $version,
                409,
                'Credentials changed during verification.'
            );

            $locked->forceFill([
                'status' => 'verified',
                'verified_at' => now(),
                'updated_by' => $request->user()->id,
            ])->save();

            $audit = new DomainAuditLog();

            $audit->forceFill([
                'actor_id' => $request->user()->id,
                'action' => 'domains.registrar.verified',
                'entity_type' => 'domain_registrar_credential',
                'entity_id' => $locked->id,
                'metadata' => [
                    'environment' => $environment,
                    'credential_version' => $version,
                ],
                'created_at' => now(),
            ])->save();
        });

        return response()->json([
            'message' =>
                'Namecheap connection verified successfully.',

            'data' => [
                'environment' => $environment,
                'verified' => true,
                'balance' => $balance,
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function balance(
        string $environment,
        NamecheapApiService $api
    ): JsonResponse {
        $credential = $this->credential($environment);

        abort_unless(
            $credential->status === 'verified'
                && $credential->verified_at,
            409,
            'Verify the registrar connection first.'
        );

        $version = $credential->credential_version;

        try {
            $balance = $api->balances($credential);

        } catch (RuntimeException $exception) {
            return response()->json([
                'message' =>
                    'Unable to retrieve the registrar balance.',
            ], 502);
        }

        abort_if(
            $credential->fresh()->credential_version !== $version,
            409,
            'Registrar credentials changed. Retry the request.'
        );

        return response()->json([
            'data' => $balance,
        ])->header('Cache-Control', 'no-store');
    }
}
