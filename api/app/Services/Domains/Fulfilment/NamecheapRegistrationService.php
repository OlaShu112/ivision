<?php

namespace App\Services\Domains\Fulfilment;

use App\Models\DomainOrder;
use App\Models\DomainOrderItem;
use App\Models\DomainRegistrarCredential;
use App\Services\Domains\Registrars\NamecheapApiService;
use DomainException;

class NamecheapRegistrationService
{
    public function __construct(
        private NamecheapApiService $api
    ) {}

    public function parameters(
        DomainOrder $order,
        DomainOrderItem $item
    ): array {
        $contact = $order->registrant_snapshot;

        if (!is_array($contact)) {
            throw new DomainException(
                'Registrant snapshot unavailable.'
            );
        }

        $required = [
            'first_name',
            'last_name',
            'email',
            'telephone',
            'address_line_one',
            'city',
            'postal_code',
            'country_code',
        ];

        foreach ($required as $field) {
            if (
                !isset($contact[$field]) ||
                !is_string($contact[$field]) ||
                trim($contact[$field]) === ''
            ) {
                throw new DomainException(
                    'Incomplete registrant information.'
                );
            }
        }

        if ($contact['country_code'] !== 'GB') {
            throw new DomainException(
                'Unsupported registrant country.'
            );
        }

        if (
            !preg_match(
                '/^\+44([1-9][0-9]{8,10})$/D',
                $contact['telephone'],
                $phone
            )
        ) {
            throw new DomainException(
                'Invalid registrant telephone.'
            );
        }

        $parameters = [
            'DomainName' => $item->domain_name,
            'Years' => $item->registration_years,
            'IsPremiumDomain' => 'false',
            'AddFreeWhoisguard' => 'no',
            'WGEnabled' => 'no',
        ];

        foreach ([
            'Registrant',
            'Tech',
            'Admin',
            'AuxBilling',
        ] as $prefix) {
            $parameters[$prefix . 'FirstName'] =
                $contact['first_name'];

            $parameters[$prefix . 'LastName'] =
                $contact['last_name'];

            $parameters[$prefix . 'OrganizationName'] =
                $contact['organisation'] ?? '';

            $parameters[$prefix . 'Address1'] =
                $contact['address_line_one'];

            $parameters[$prefix . 'Address2'] =
                $contact['address_line_two'] ?? '';

            $parameters[$prefix . 'City'] =
                $contact['city'];

            $parameters[$prefix . 'StateProvince'] =
                $contact['region'] ?: $contact['city'];

            $parameters[$prefix . 'PostalCode'] =
                $contact['postal_code'];

            $parameters[$prefix . 'Country'] = 'GB';

            $parameters[$prefix . 'Phone'] =
                '+44.' . $phone[1];

            $parameters[$prefix . 'EmailAddress'] =
                $contact['email'];
        }

        return $parameters;
    }

    public function availability(
        DomainRegistrarCredential $credential,
        string $domain
    ): string {
        $xml = $this->api->request(
            $credential,
            'namecheap.domains.check',
            ['DomainList' => $domain]
        );

        $nodes = $xml->xpath(
            '//*[local-name()="DomainCheckResult"]'
        ) ?: [];

        if (count($nodes) !== 1) {
            return 'unverified';
        }

        $result = $nodes[0];

        if (
            strtolower((string) $result['Domain']) !== $domain ||
            (string) $result['ErrorNo'] !== '0'
        ) {
            return 'unverified';
        }

        if (
            strtolower((string) $result['Available']) === 'false'
        ) {
            return 'unavailable';
        }

        if (
            strtolower((string) $result['Available']) === 'true' &&
            strtolower((string) $result['IsPremiumName']) === 'false'
        ) {
            return 'available';
        }

        return 'unverified';
    }

    public function register(
        DomainRegistrarCredential $credential,
        array $parameters
    ): array {
        $xml = $this->api->registerDomain(
            $credential,
            $parameters
        );

        $nodes = $xml->xpath(
            '//*[local-name()="DomainCreateResult"]'
        ) ?: [];

        if (count($nodes) !== 1) {
            throw new DomainException(
                'Registration result requires investigation.'
            );
        }

        $result = $nodes[0];

        if (
            strtolower((string) $result['Domain']) !==
                $parameters['DomainName'] ||
            strtolower((string) $result['Registered']) !== 'true' ||
            !ctype_digit((string) $result['DomainID']) ||
            (string) $result['DomainID'] === '0'
        ) {
            throw new DomainException(
                'Registration success could not be established.'
            );
        }

        return [
            'domain_name' => (string) $result['Domain'],
            'registrar_domain_id' => (string) $result['DomainID'],
            'registrar_order_id' => (string) $result['OrderID'],
            'registrar_transaction_id' =>
                (string) $result['TransactionID'],
            'charged_amount' => (string) $result['ChargedAmount'],
        ];
    }
}
