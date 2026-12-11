<?php

namespace App\Http\Controllers\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainExtension;
use App\Models\DomainPrice;
use App\Services\Domains\DomainAvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class PublicDomainController extends Controller
{
    public function extensions(): JsonResponse
    {
        $extensions = DomainExtension::query()
            ->where('is_active', true)
            ->where('registration_enabled', true)
            ->orderByDesc('is_featured')
            ->orderBy('extension')
            ->get([
                'id',
                'extension',
                'display_name',
                'description',
                'minimum_years',
                'maximum_years',
                'is_featured',
            ]);

        return response()->json([
            'data' => $extensions,
        ]);
    }

    public function pricing(): JsonResponse
    {
        $prices = DomainPrice::query()
            ->where('environment', 'production')
            ->where('is_active', true)
            ->where('currency', 'GBP')
            ->whereNotNull('starts_at')
            ->where('starts_at', '<=', now())
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->whereHas('extension', function ($query) {
                $query->where('is_active', true)
                    ->where('registration_enabled', true);
            })
            ->with('extension:id,extension,display_name')
            ->get();

        return response()->json([
            'data' => $prices->map(fn ($price) => [
                'extension' => $price->extension->extension,
                'operation' => $price->operation,
                'registration_years' =>
                    $price->registration_years,
                'currency' => $price->currency,
                'retail_price_minor' =>
                    $price->retail_price_minor,
            ])->values(),
        ]);
    }

    public function search(
        Request $request,
        DomainAvailabilityService $availability
    ): JsonResponse {
        abort_unless(
            config('domains.enabled') === true
                && config('domains.search_enabled') === true,
            503,
            'Domain search is not currently enabled.'
        );

        $validated = $request->validate([
            'q' => 'required|string|max:253',
        ]);

        $query = strtolower(
            rtrim(trim($validated['q']), '.')
        );

        abort_unless(
            preg_match(
                '/^[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?$/',
                $query
            ),
            422,
            'Enter a valid domain name.'
        );

        $label = explode('.', $query)[0];

        abort_unless(
            preg_match(
                '/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/',
                $label
            ),
            422,
            'Enter a valid domain label.'
        );

        $extensions = DomainExtension::query()
            ->where('is_active', true)
            ->where('registration_enabled', true)
            ->orderByDesc('is_featured')
            ->orderBy('extension')
            ->get();

        $domains = [];

        foreach ($extensions as $extension) {
            if ($query === $label . '.' . $extension->extension) {
                $domains[] = $query;
                break;
            }
        }

        foreach ($extensions->take(10) as $extension) {
            $domains[] = $label . '.' . $extension->extension;
        }

        $domains = array_values(array_unique($domains));

        abort_if(
            !$domains,
            503,
            'No domain extensions are currently published.'
        );

        try {
            $result = $availability->check(
                $domains,
                'production'
            );
        } catch (RuntimeException $exception) {
            abort(
                502,
                'Domain availability is temporarily unavailable.'
            );
        }

        foreach ($result['results'] as &$item) {
            $extensionName = substr(
                $item['domain'],
                strlen($label) + 1
            );

            $extension = $extensions->firstWhere(
                'extension',
                $extensionName
            );

            $item['registration_price_minor'] = null;
            $item['renewal_price_minor'] = null;

            if (
                $extension
                && $item['availability_verified']
                && $item['available']
                && $item['is_premium'] === false
            ) {
                $prices = DomainPrice::query()
                    ->where(
                        'domain_extension_id',
                        $extension->id
                    )
                    ->where('environment', 'production')
                    ->where('currency', 'GBP')
                    ->where('registration_years', 1)
                    ->where('is_active', true)
                    ->whereNotNull('starts_at')
                    ->where('starts_at', '<=', now())
                    ->where(function ($query) {
                        $query->whereNull('ends_at')
                            ->orWhere('ends_at', '>', now());
                    })
                    ->get();

                $item['registration_price_minor'] =
                    $prices->firstWhere(
                        'operation', 'register'
                    )?->retail_price_minor;

                $item['renewal_price_minor'] =
                    $prices->firstWhere(
                        'operation', 'renew'
                    )?->retail_price_minor;
            }

            $item['purchase_enabled'] = false;
        }

        unset($item);

        return response()->json([
            'data' => $result,
        ])->header('Cache-Control', 'no-store');
    }
}
