<?php

namespace App\Http\Controllers\Admin\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainExtension;
use App\Models\DomainRegistrarCredential;
use App\Models\DomainAuditLog;
use App\Services\Domains\DomainPublicPricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DomainExtensionPublicationController extends Controller
{
    public function update(
        Request $request,
        DomainExtension $extension,
        DomainPublicPricingService $pricing
    ) {
        $validated = $request->validate([
            'published' => ['required', 'boolean'],
            'confirmed' => ['required', 'accepted'],
        ]);

        $published = (bool) $validated['published'];

        $result = DB::transaction(function () use (
            $request,
            $extension,
            $pricing,
            $published
        ) {
            $current = DomainExtension::query()
                ->lockForUpdate()
                ->findOrFail($extension->id);

            if ($published) {
                abort_unless(
                    $current->synchronised_at &&
                    $current->minimum_years !== null &&
                    $current->maximum_years !== null &&
                    $current->minimum_years >= 1 &&
                    $current->maximum_years >=
                        $current->minimum_years,
                    422,
                    'Synchronise and verify the extension first.'
                );

                $registrar = DomainRegistrarCredential::query()
                    ->where(
                        'domain_registrar_id',
                        $current->domain_registrar_id
                    )
                    ->where('environment', 'production')
                    ->where('status', 'verified')
                    ->where('is_active', true)
                    ->whereNotNull('verified_at')
                    ->whereHas(
                        'registrar',
                        fn ($query) => $query
                            ->where('is_enabled', true)
                    )
                    ->lockForUpdate()
                    ->first();

                abort_unless(
                    $registrar,
                    422,
                    'An active production registrar is required.'
                );

                $quote = $pricing->forExtension(
                    $current->id,
                    $current->minimum_years
                );

                abort_unless(
                    $quote,
                    422,
                    'Approved registration and renewal pricing is required.'
                );
            }

            $current->forceFill([
                'is_active' => $published,
                'registration_enabled' => $published,
            ])->save();

            $audit = new DomainAuditLog();

            $audit->forceFill([
                'actor_id' => $request->user()->id,

                'action' => $published
                    ? 'domains.extensions.published'
                    : 'domains.extensions.unpublished',

                'entity_type' => 'domain_extension',
                'entity_id' => $current->id,

                'metadata' => [
                    'extension' => $current->extension,
                    'published' => $published,
                ],

                'created_at' => now(),
            ])->save();

            return $current->fresh();
        }, 3);

        return response()->json([
            'message' => $published
                ? 'Domain extension published.'
                : 'Domain extension unpublished.',

            'data' => $result,
        ]);
    }
}
