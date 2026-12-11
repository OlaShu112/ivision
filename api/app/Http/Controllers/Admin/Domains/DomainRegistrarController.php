<?php

namespace App\Http\Controllers\Admin\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainRegistrar;
use App\Models\DomainRegistrarCredential;
use App\Models\DomainAuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DomainRegistrarController extends Controller
{
    public function index(): JsonResponse
    {
        $registrars = DomainRegistrar::query()
            ->with('credentials')
            ->get()
            ->map(fn ($registrar) => [
                'id' => $registrar->id,
                'name' => $registrar->name,
                'code' => $registrar->code,
                'enabled' => $registrar->is_enabled,
                'environments' =>
                    $registrar->credentials
                        ->map(
                            fn ($credential) =>
                                $this->snapshot($credential)
                        )
                        ->values(),
            ]);

        return response()->json([
            'data' => $registrars,
        ])->header(
            'Cache-Control',
            'no-store, private'
        );
    }

    public function update(
        Request $request,
        string $environment
    ): JsonResponse {
        abort_unless(
            in_array(
                $environment,
                ['sandbox', 'production'],
                true
            ),
            404
        );

        abort_if(
            config('app.debug') !== false,
            403,
            'Disable application debug mode before saving credentials.'
        );

        abort_if(
            !app()->environment('local', 'testing')
            && !$request->isSecure(),
            403,
            'HTTPS is required.'
        );

        $validated = $request->validate([
            'api_username' => [
                'required',
                'string',
                'max:150',
            ],
            'api_key' => [
                'required',
                'string',
                'max:512',
            ],
            'account_username' => [
                'required',
                'string',
                'max:150',
            ],
            'client_ip' => [
                'required',
                'ipv4',
            ],
            'credential_version' => [
                'required',
                'integer',
                'min:0',
            ],
            'is_active' => ['prohibited'],
            'status' => ['prohibited'],
            'verified_at' => ['prohibited'],
        ]);

        $registrar = DomainRegistrar::query()
            ->where('code', 'namecheap')
            ->firstOrFail();

        $credential = DB::transaction(function () use (
            $request,
            $registrar,
            $environment,
            $validated
        ) {
            $credential = DomainRegistrarCredential::query()
                ->where(
                    'domain_registrar_id',
                    $registrar->id
                )
                ->where('environment', $environment)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $credential->is_active,
                409,
                'Active registrar credentials cannot be replaced.'
            );

            abort_if(
                $credential->credential_version
                    !== (int) $validated['credential_version'],
                409,
                'Credentials have changed. Refresh and try again.'
            );

            $credential->forceFill([
                'api_username' => $validated['api_username'],
                'api_key' => $validated['api_key'],
                'account_username' => $validated['account_username'],
                'client_ip' => $validated['client_ip'],
                'status' => 'pending_verification',
                'verified_at' => null,
                'is_active' => false,
                'credential_version' =>
                    $credential->credential_version + 1,
                'updated_by' => $request->user()->id,
            ])->save();

            $audit = new DomainAuditLog();

            $audit->forceFill([
                'actor_id' => $request->user()->id,
                'action' => 'domains.registrar.credentials.saved',
                'entity_type' => 'domain_registrar_credential',
                'entity_id' => $credential->id,
                'metadata' => [
                    'registrar' => 'namecheap',
                    'environment' => $environment,
                    'credential_version' =>
                        $credential->credential_version,
                ],
                'created_at' => now(),
            ])->save();

            return $credential;
        });

        return response()->json([
            'message' =>
                'Credentials saved. Registrar verification is required.',
            'data' => $this->snapshot($credential),
        ])->header(
            'Cache-Control',
            'no-store, private'
        );
    }

    private function snapshot(
        DomainRegistrarCredential $credential
    ): array {
        return [
            'id' => $credential->id,
            'environment' => $credential->environment,
            'status' => $credential->status,
            'is_active' => $credential->is_active,
            'credential_version' =>
                $credential->credential_version,
            'api_username_configured' =>
                !empty($credential->getRawOriginal('api_username')),
            'api_key_configured' =>
                !empty($credential->getRawOriginal('api_key')),
            'account_username_configured' =>
                !empty($credential->getRawOriginal('account_username')),
            'client_ip_configured' =>
                !empty($credential->getRawOriginal('client_ip')),
            'verified_at' => $credential->verified_at,
            'activation_available' => false,
        ];
    }
}
