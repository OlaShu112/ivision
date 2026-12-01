<?php

namespace App\Services\Currency;

use App\Models\User;
use App\Models\Currency;
use App\Models\Country;
use App\Models\ExchangeRate;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use DateTimeInterface;

class InternationalAuditService
{
    private const CURRENCY_FIELDS = [
        'id',
        'code',
        'name',
        'symbol',
        'decimal_places',
        'locale',
        'is_active',
        'payments_enabled',
        'automatic_conversion_enabled',
        'sort_order',
    ];

    private const COUNTRY_FIELDS = [
        'id',
        'code',
        'name',
        'currency_id',
        'region',
        'locale',
        'is_active',
        'registration_enabled',
        'payments_enabled',
    ];

    private const EXCHANGE_RATE_FIELDS = [
        'id',
        'base_currency_id',
        'target_currency_id',
        'rate',
        'provider',
        'source_reference',
        'is_manual',
        'effective_at',
        'expires_at',
        'created_by',
    ];

    public function __construct(
        private readonly AuditService $audit
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Capture Record Snapshot
    |--------------------------------------------------------------------------
    */

    public function snapshot(Model $record): array
    {
        $fields = match (true) {
            $record instanceof Currency =>
                self::CURRENCY_FIELDS,

            $record instanceof Country =>
                self::COUNTRY_FIELDS,

            $record instanceof ExchangeRate =>
                self::EXCHANGE_RATE_FIELDS,

            default => throw new InvalidArgumentException(
                'Unsupported international audit entity.'
            ),
        };

        $snapshot = [];

        foreach ($fields as $field) {
            $value = $record->getAttribute($field);

            if ($value instanceof DateTimeInterface) {
                $value = $value->format(DATE_ATOM);
            }

            if (is_scalar($value) || $value === null) {
                $snapshot[$field] = $value;
            }
        }

        return $snapshot;
    }

    /*
    |--------------------------------------------------------------------------
    | Identify Changed Fields
    |--------------------------------------------------------------------------
    */

    public function changes(
        ?array $before,
        array $after
    ): array {
        $changes = [];

        foreach ($after as $field => $value) {
            $previous = $before[$field] ?? null;

            if ($previous !== $value) {
                $changes[$field] = [
                    'previous' => $previous,
                    'current' => $value,
                ];
            }
        }

        return $changes;
    }

    /*
    |--------------------------------------------------------------------------
    | Record Administrative Operation
    |--------------------------------------------------------------------------
    */

    public function record(
        User $administrator,
        string $action,
        Model $record,
        ?array $before,
        string $reason
    ): void {
        if (!$administrator->isAdmin()) {
            throw new AuthorizationException(
                'Administrator access required.'
            );
        }

        $reason = trim($reason);

        if (
            mb_strlen($reason) < 5
            || mb_strlen($reason) > 1000
        ) {
            throw ValidationException::withMessages([
                'reason' =>
                    'A change reason between 5 and 1000 characters is required.',
            ]);
        }

        $entityType = match (true) {
            $record instanceof Currency => 'currency',

            $record instanceof Country => 'country',

            $record instanceof ExchangeRate =>
                'exchange_rate',

            default => throw new InvalidArgumentException(
                'Unsupported international audit entity.'
            ),
        };

        $allowedActions = match ($entityType) {
            'currency' => [
                'international.currency.updated',
            ],

            'country' => [
                'international.country.updated',
            ],

            'exchange_rate' => [
                'international.exchange_rate.created',
            ],
        };

        if (!in_array(
            $action,
            $allowedActions,
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid international audit action.'
            );
        }

        $after = $this->snapshot($record);

        $before = $before === null
            ? null
            : array_intersect_key($before, $after);

        $this->audit->record(
            action: $action,

            userId: $administrator->id,

            entityType: $entityType,

            entityId: $record->getKey(),

            metadata: [
                'module' => 'international',

                'outcome' => 'success',

                'reason' => $reason,

                'before' => $before,

                'after' => $after,

                'changes' => $this->changes(
                    $before,
                    $after
                ),

                'recorded_at' =>
                    now()->toIso8601String(),
            ]
        );
    }
}