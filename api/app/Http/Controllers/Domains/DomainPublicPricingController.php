<?php

namespace App\Http\Controllers\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainExtension;
use App\Services\Domains\DomainPublicPricingService;
use Illuminate\Http\Request;

class DomainPublicPricingController extends Controller
{
    public function index(
        Request $request,
        DomainPublicPricingService $pricing
    ) {
        abort_unless(
            config('domains.enabled') === true &&
            config('domains.search_enabled') === true,
            503,
            'Domain pricing is currently unavailable.'
        );

        $validated = $request->validate([
            'extension' => [
                'nullable',
                'string',
                'max:63',
            ],
            'years' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $years = (int) ($validated['years'] ?? 1);

        $extensions = DomainExtension::query()
            ->where('is_active', true)
            ->where('registration_enabled', true)
            ->where('minimum_years', '<=', $years)
            ->where('maximum_years', '>=', $years)
            ->when(
                !empty($validated['extension']),
                fn ($query) => $query->where(
                    'extension',
                    strtolower(
                        ltrim($validated['extension'], '.')
                    )
                )
            )
            ->orderByDesc('is_featured')
            ->orderBy('extension')
            ->limit(100)
            ->get();

        $records = [];

        foreach ($extensions as $extension) {
            $quote = $pricing->forExtension(
                $extension->id,
                $years
            );

            if (!$quote) {
                continue;
            }

            $records[] = array_merge($quote, [
                'extension' => $extension->extension,
                'display_name' => $extension->display_name,
                'minimum_years' => $extension->minimum_years,
                'maximum_years' => $extension->maximum_years,
            ]);
        }

        return response()->json([
            'data' => $records,
        ])->header('Cache-Control', 'no-store');
    }
}
