<?php

namespace App\Services\Domains\Registrars;

use App\Models\DomainRegistrarCredential;

class ActiveRegistrarService
{
    public function resolve(
        ?string $environment = null
    ): DomainRegistrarCredential {
        $query = DomainRegistrarCredential::query()
            ->where('is_active', true)
            ->where('status', 'verified')
            ->whereNotNull('verified_at')
            ->whereHas('registrar', function ($query) {
                $query
                    ->where('code', 'namecheap')
                    ->where('is_enabled', true);
            });

        if ($environment !== null) {
            $query->where('environment', $environment);
        }

        $credentials = $query->get();

        abort_unless(
            $credentials->count() === 1,
            503,
            'An active verified registrar is required.'
        );

        return $credentials->first();
    }
}
