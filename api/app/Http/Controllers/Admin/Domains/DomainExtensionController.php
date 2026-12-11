<?php

namespace App\Http\Controllers\Admin\Domains;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\DomainAuditLog;
use App\Models\DomainExtension;
use App\Models\DomainRegistrar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DomainExtensionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = DomainExtension::query()
            ->with('registrar:id,name,code')
            ->orderBy('extension');

        if (!empty($validated['search'])) {
            $search = trim($validated['search']);

            $query->where(function ($query) use ($search) {
                $query
                    ->where('extension', 'ilike', '%' . $search . '%')
                    ->orWhere('display_name', 'ilike', '%' . $search . '%');
            });
        }

        return response()->json(
            $query->paginate(
                $validated['per_page'] ?? 25
            )
        );
    }

    public function store(Request $request): JsonResponse
    {
        $registrar = DomainRegistrar::query()
            ->where('code', config('domains.registrar'))
            ->firstOrFail();

        $validated = $request->validate([
            'extension' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9]+(?:[.-][a-z0-9]+)*$/',
                Rule::unique('domain_extensions')
                    ->where(
                        'domain_registrar_id',
                        $registrar->id
                    ),
            ],
            'display_name' => [
                'required',
                'string',
                'max:150',
            ],
            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'is_featured' => [
                'required',
                'boolean',
            ],
            'is_active' => ['prohibited'],
            'registration_enabled' => ['prohibited'],
            'renewal_enabled' => ['prohibited'],
            'transfer_enabled' => ['prohibited'],
            'minimum_years' => ['prohibited'],
            'maximum_years' => ['prohibited'],
            'privacy_supported' => ['prohibited'],
        ]);

        $extension = DB::transaction(function () use (
            $request,
            $registrar,
            $validated
        ) {
            $extension = new DomainExtension();

            $extension->forceFill([
                ...$validated,
                'domain_registrar_id' => $registrar->id,
                'is_active' => false,
                'registration_enabled' => false,
                'renewal_enabled' => false,
                'transfer_enabled' => false,
            ])->save();

            $this->audit(
                $request,
                'domains.extension.created',
                $extension
            );

            return $extension;
        });

        return response()->json([
            'message' => 'Domain extension created.',
            'data' => $extension,
        ], 201);
    }

    public function update(
        Request $request,
        DomainExtension $extension
    ): JsonResponse {
        $validated = $request->validate([
            'display_name' => [
                'required',
                'string',
                'max:150',
            ],
            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'is_featured' => [
                'required',
                'boolean',
            ],
            'extension' => ['prohibited'],
            'domain_registrar_id' => ['prohibited'],
            'is_active' => ['prohibited'],
            'registration_enabled' => ['prohibited'],
            'renewal_enabled' => ['prohibited'],
            'transfer_enabled' => ['prohibited'],
            'minimum_years' => ['prohibited'],
            'maximum_years' => ['prohibited'],
            'privacy_supported' => ['prohibited'],
        ]);

        $extension = DB::transaction(function () use (
            $request,
            $extension,
            $validated
        ) {
            $locked = DomainExtension::query()
                ->lockForUpdate()
                ->findOrFail($extension->id);

            $locked->forceFill($validated)->save();

            $this->audit(
                $request,
                'domains.extension.updated',
                $locked
            );

            return $locked;
        });

        return response()->json([
            'message' => 'Domain extension updated.',
            'data' => $extension,
        ]);
    }

    public function destroy(
        Request $request,
        DomainExtension $extension
    ): JsonResponse {
        DB::transaction(function () use (
            $request,
            $extension
        ) {
            $locked = DomainExtension::query()
                ->lockForUpdate()
                ->findOrFail($extension->id);

            abort_if(
                $locked->is_active
                || $locked->registration_enabled
                || $locked->renewal_enabled
                || $locked->transfer_enabled
                || $locked->prices()->exists()
                || $locked->promotions()->exists()
                || Domain::where(
                    'domain_extension_id',
                    $locked->id
                )->exists(),
                409,
                'This extension is active or referenced and cannot be deleted.'
            );

            $this->audit(
                $request,
                'domains.extension.deleted',
                $locked
            );

            $locked->delete();
        });

        return response()->json([
            'message' => 'Domain extension deleted.',
        ]);
    }

    private function audit(
        Request $request,
        string $action,
        DomainExtension $extension
    ): void {
        $audit = new DomainAuditLog();

        $audit->forceFill([
            'actor_id' => $request->user()->id,
            'action' => $action,
            'entity_type' => 'domain_extension',
            'entity_id' => $extension->id,
            'metadata' => [
                'extension' => $extension->extension,
                'display_name' => $extension->display_name,
                'is_featured' => $extension->is_featured,
            ],
            'created_at' => now(),
        ])->save();
    }
}
