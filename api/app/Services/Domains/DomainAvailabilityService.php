<?php

namespace App\Services\Domains;

use App\Services\Domains\Registrars\ActiveRegistrarService;
use App\Services\Domains\Registrars\NamecheapApiService;
use RuntimeException;

class DomainAvailabilityService
{
    public function __construct(
        private ActiveRegistrarService $registrars,
        private NamecheapApiService $api
    ) {}

    public function check(
        array $domains,
        ?string $environment = null
    ): array {
        $credential = $this->registrars->resolve(
            $environment
        );

        $domains = array_values(array_unique(
            array_map(
                fn ($domain) => strtolower(
                    rtrim(trim($domain), '.')
                ),
                $domains
            )
        ));

        abort_if(
            count($domains) < 1 || count($domains) > 20,
            422,
            'Search between 1 and 20 domains.'
        );

        foreach ($domains as $domain) {
            abort_unless(
                strlen($domain) <= 253
                    && preg_match(
                        '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
                        $domain
                    ),
                422,
                'Invalid domain name.'
            );
        }

        $xml = $this->api->request(
            $credential,
            'namecheap.domains.check',
            [
                'DomainList' => implode(',', $domains),
            ]
        );

        $nodes = $xml->xpath(
            '//*[local-name()="DomainCheckResult"]'
        ) ?: [];

        $results = [];

        foreach ($nodes as $node) {
            $attributes = $node->attributes();

            $domain = strtolower(
                (string) $attributes['Domain']
            );

            if (!in_array($domain, $domains, true)) {
                continue;
            }

            $available = strtolower(
                (string) $attributes['Available']
            );

            $premium = strtolower(
                (string) $attributes['IsPremiumName']
            );

            $error = (string)
                $attributes['ErrorNo'];

            $verified = in_array(
                $available,
                ['true', 'false'],
                true
            ) && $error === '0';

            $results[$domain] = [
                'domain' => $domain,
                'available' => $verified
                    ? $available === 'true'
                    : null,
                'availability_verified' => $verified,
                'is_premium' => match ($premium) {
                    'true' => true,
                    'false' => false,
                    default => null,
                },
                'purchase_enabled' => false,
                'retail_price_minor' => null,
                'currency' => 'GBP',
            ];
        }

        if (!$results) {
            throw new RuntimeException(
                'No domain availability results were returned.'
            );
        }

        return [
            'environment' => $credential->environment,
            'results' => array_map(
                fn ($domain) => $results[$domain] ?? [
                    'domain' => $domain,
                    'available' => null,
                    'availability_verified' => false,
                    'is_premium' => null,
                    'purchase_enabled' => false,
                    'retail_price_minor' => null,
                    'currency' => 'GBP',
                ],
                $domains
            ),
            'checked_at' => now()->toIso8601String(),
        ];
    }
}
