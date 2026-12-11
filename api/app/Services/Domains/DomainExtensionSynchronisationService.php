<?php

namespace App\Services\Domains;

use App\Models\DomainExtension;
use App\Models\DomainAuditLog;
use App\Services\Domains\Registrars\ActiveRegistrarService;
use App\Services\Domains\Registrars\NamecheapApiService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DomainExtensionSynchronisationService
{
    public function __construct(
        private ActiveRegistrarService $registrars,
        private NamecheapApiService $api
    ) {}

    public function synchronise(int $actorId): array
    {
        $credential = $this->registrars->resolve();

        $xml = $this->api->request(
            $credential,
            'namecheap.domains.getTldList'
        );

        $nodes = $xml->xpath(
            '//*[local-name()="Tld"]'
        ) ?: [];

        if (count($nodes) === 0) {
            throw new RuntimeException(
                'No registrar extensions were returned.'
            );
        }

        $catalogue = [];

        foreach ($nodes as $node) {
            $attributes = $node->attributes();

            $extension = strtolower(
                ltrim(
                    trim((string) $attributes['Name']),
                    '.'
                )
            );

            if (
                strlen($extension) > 100
                || !preg_match(
                    '/^[a-z0-9]+(?:[.-][a-z0-9]+)*$/',
                    $extension
                )
            ) {
                continue;
            }

            $minimum = (int)
                $attributes['MinRegisterYears'];

            $maximum = (int)
                $attributes['MaxRegisterYears'];

            if (
                $minimum < 1
                || $maximum < $minimum
                || $maximum > 100
            ) {
                $minimum = null;
                $maximum = null;
            }

            $catalogue[$extension] = [
                'extension' => $extension,
                'minimum_years' => $minimum,
                'maximum_years' => $maximum,
            ];
        }

        if (!$catalogue) {
            throw new RuntimeException(
                'Registrar catalogue contained no valid extensions.'
            );
        }

        return DB::transaction(function () use (
            $catalogue,
            $credential,
            $actorId
        ) {
            $active = $this->registrars->resolve();

            abort_if(
                $active->id !== $credential->id
                    || $active->credential_version
                        !== $credential->credential_version,
                409,
                'Registrar configuration changed.'
            );

            $created = 0;
            $updated = 0;

            foreach ($catalogue as $extension => $data) {
                $record = DomainExtension::query()
                    ->where(
                        'domain_registrar_id',
                        $credential->domain_registrar_id
                    )
                    ->where('extension', $extension)
                    ->lockForUpdate()
                    ->first();

                if (!$record) {
                    $record = new DomainExtension();

                    $record->forceFill([
                        'domain_registrar_id' =>
                            $credential->domain_registrar_id,
                        'extension' => $extension,
                        'display_name' => '.' . $extension,
                        'is_featured' => false,
                        'is_active' => false,
                        'registration_enabled' => false,
                        'renewal_enabled' => false,
                        'transfer_enabled' => false,
                        'privacy_supported' => false,
                    ]);

                    $created++;
                } else {
                    $updated++;
                }

                $record->forceFill([
                    'minimum_years' =>
                        $data['minimum_years'],
                    'maximum_years' =>
                        $data['maximum_years'],
                    'synchronised_at' => now(),
                ])->save();
            }

            $result = [
                'environment' => $credential->environment,
                'received' => count($catalogue),
                'created' => $created,
                'updated' => $updated,
                'synchronised_at' => now()->toIso8601String(),
            ];

            $audit = new DomainAuditLog();

            $audit->forceFill([
                'actor_id' => $actorId,
                'action' => 'domains.extensions.synchronised',
                'entity_type' => 'domain_registrar',
                'entity_id' =>
                    $credential->domain_registrar_id,
                'metadata' => $result,
                'created_at' => now(),
            ])->save();

            return $result;
        }, 3);
    }
}
