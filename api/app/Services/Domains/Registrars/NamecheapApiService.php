<?php

namespace App\Services\Domains\Registrars;

use App\Models\DomainRegistrarCredential;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class NamecheapApiService
{
    private const ENDPOINTS = [
        'sandbox' =>
            'https://api.sandbox.namecheap.com/xml.response',

        'production' =>
            'https://api.namecheap.com/xml.response',
    ];

    private const READ_COMMANDS = [
        'namecheap.users.getBalances',
        'namecheap.users.getPricing',
        'namecheap.domains.check',
        'namecheap.domains.getTldList',
        'namecheap.domains.getInfo',
    ];


    public function registerDomain(
        DomainRegistrarCredential $credential,
        array $parameters
    ): \SimpleXMLElement {
        if (
            config('domains.enabled') !== true ||
            config('domains.registration_enabled') !== true ||
            config('domain-fulfilment.automatic_registration') !== true
        ) {
            throw new RuntimeException(
                'Automatic domain registration is disabled.'
            );
        }

        if (
            $credential->environment !== 'production' ||
            !$credential->is_active ||
            $credential->status !== 'verified' ||
            !$credential->verified_at
        ) {
            throw new RuntimeException(
                'Verified production registrar credentials are required.'
            );
        }

        return $this->executeRequest(
            $credential,
            'namecheap.domains.create',
            $parameters
        );
    }

    public function request(
        DomainRegistrarCredential $credential,
        string $command,
        array $parameters = []
    ): \SimpleXMLElement {
        if (!in_array(
            $command,
            self::READ_COMMANDS,
            true
        )) {
            throw new RuntimeException(
                'Registrar command is not permitted.'
            );
        }


        return $this->executeRequest(
            $credential,
            $command,
            $parameters
        );
    }

    private function executeRequest(
        DomainRegistrarCredential $credential,
        string $command,
        array $parameters
    ): \SimpleXMLElement {
        $endpoint = self::ENDPOINTS[
            $credential->environment
        ] ?? null;

        if (!$endpoint) {
            throw new RuntimeException(
                'Invalid registrar environment.'
            );
        }

        try {
            $authentication = [
                'ApiUser' => $credential->api_username,
                'ApiKey' => $credential->api_key,
                'UserName' => $credential->account_username,
                'ClientIp' => $credential->client_ip,
                'Command' => $command,
            ];

            foreach ($authentication as $value) {
                if (blank($value)) {
                    throw new RuntimeException(
                        'Incomplete registrar configuration.'
                    );
                }
            }

            $response = Http::asForm()
                ->accept('application/xml')
                ->connectTimeout(10)
                ->timeout(30)
                ->withOptions([
                    'allow_redirects' => false,
                    'debug' => false,
                ])
                ->post(
                    $endpoint,
                    array_merge(
                        $parameters,
                        $authentication
                    )
                );

            if (!$response->successful()) {
                throw new RuntimeException(
                    'Registrar request failed.'
                );
            }

            $body = $response->body();

            if (
                strlen($body) > 10000000 ||
                stripos($body, '<!DOCTYPE') !== false ||
                stripos($body, '<!ENTITY') !== false
            ) {
                throw new RuntimeException(
                    'Invalid registrar response.'
                );
            }

            $xml = simplexml_load_string(
                $body,
                \SimpleXMLElement::class,
                LIBXML_NONET |
                LIBXML_NOERROR |
                LIBXML_NOWARNING
            );

            if (
                $xml === false ||
                strtoupper((string) $xml['Status']) !== 'OK'
            ) {
                throw new RuntimeException(
                    'Registrar rejected the request.'
                );
            }

            return $xml;

        } catch (Throwable $exception) {
            // Never propagate HTTP request details,
            // credentials or raw registrar responses.

            throw new RuntimeException(
                'Unable to complete the Namecheap request. '
                . 'Check API credentials, IP whitelisting '
                . 'and registrar connectivity.'
            );
        }
    }

    public function balances(
        DomainRegistrarCredential $credential
    ): array {
        $xml = $this->request(
            $credential,
            'namecheap.users.getBalances'
        );

        $results = $xml->xpath(
            '//*[local-name()="UserGetBalancesResult"]'
        );

        $result = $results[0] ?? null;

        if (!$result) {
            throw new RuntimeException(
                'Registrar balance response unavailable.'
            );
        }

        $attributes = $result->attributes();

        $currency = strtoupper(
            (string) $attributes['Currency']
        );

        $available = (string)
            $attributes['AvailableBalance'];

        $balance = (string)
            $attributes['AccountBalance'];

        $renewal = (string)
            $attributes['FundsRequiredForAutoRenew'];

        foreach ([$available, $balance, $renewal] as $amount) {
            if (!is_numeric($amount)) {
                throw new RuntimeException(
                    'Invalid registrar balance response.'
                );
            }
        }

        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new RuntimeException(
                'Invalid registrar currency.'
            );
        }

        return [
            'currency' => $currency,
            'available_balance' => $available,
            'account_balance' => $balance,
            'renewal_funds_required' => $renewal,
            'retrieved_at' => now()->toIso8601String(),
        ];
    }
}
