<?php

namespace App\Http\Controllers\Admin\International;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InternationalAuditController extends Controller
{
    private const ACTIONS = [
        'international.currency.updated',

        'international.country.updated',

        'international.exchange_rate.created',

        'international.permission.initialized',

        'international.settings.updated',
    ];

    private const ENTITY_TYPES = [
        'currency',

        'country',

        'exchange_rate',

        'user',

        'platform_settings',
    ];

    /*
    |--------------------------------------------------------------------------
    | International Audit History
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request
    ): JsonResponse {
        $validated = $request->validate([
            'action' => [
                'nullable',
                Rule::in(self::ACTIONS),
            ],

            'entity_type' => [
                'nullable',
                Rule::in(self::ENTITY_TYPES),
            ],

            'entity_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'administrator_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'date_from' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:date_from',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ]);

        $query = $this->internationalQuery();

        if (!empty($validated['action'])) {
            $query->where(
                'action',
                $validated['action']
            );
        }

        if (!empty($validated['entity_type'])) {
            $query->where(
                'entity_type',
                $validated['entity_type']
            );
        }

        if (!empty($validated['entity_id'])) {
            $query->where(
                'entity_id',
                $validated['entity_id']
            );
        }

        if (!empty($validated['administrator_id'])) {
            $query->where(
                'user_id',
                $validated['administrator_id']
            );
        }

        if (!empty($validated['date_from'])) {
            $query->whereDate(
                'created_at',
                '>=',
                $validated['date_from']
            );
        }

        if (!empty($validated['date_to'])) {
            $query->whereDate(
                'created_at',
                '<=',
                $validated['date_to']
            );
        }

        $records = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                $validated['per_page'] ?? 25
            );

        return response()->json([
            'data' => $records->getCollection()
                ->map(
                    fn (AuditLog $record) =>
                        $this->formatRecord($record)
                )
                ->values(),

            'meta' => [
                'current_page' =>
                    $records->currentPage(),

                'last_page' =>
                    $records->lastPage(),

                'per_page' =>
                    $records->perPage(),

                'total' =>
                    $records->total(),
            ],

            'filters' => [
                'actions' => self::ACTIONS,

                'entity_types' =>
                    self::ENTITY_TYPES,
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Individual Audit Record
    |--------------------------------------------------------------------------
    */

    public function show(
        int $log
    ): JsonResponse {
        $record = $this->internationalQuery()
            ->findOrFail($log);

        return response()->json([
            'data' =>
                $this->formatRecord($record),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | International Audit Scope
    |--------------------------------------------------------------------------
    */

    private function internationalQuery(): Builder
    {
        return AuditLog::query()
            ->whereIn(
                'action',
                self::ACTIONS
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Format Audit Record
    |--------------------------------------------------------------------------
    */

    private function formatRecord(
        AuditLog $record
    ): array {
        $metadata = is_array($record->metadata)
            ? $record->metadata
            : [];

        return [
            'id' => $record->id,

            'administrator_id' =>
                $record->user_id,

            'action' =>
                $record->action,

            'entity_type' =>
                $record->entity_type,

            'entity_id' =>
                $record->entity_id,

            'module' =>
                'international',

            'outcome' =>
                $metadata['outcome'] ?? null,

            'reason' =>
                $metadata['reason'] ?? null,

            'before' =>
                $metadata['before'] ?? null,

            'after' =>
                $metadata['after'] ?? null,

            'changes' =>
                $metadata['changes'] ?? [],

            'permission' =>
                $metadata['permission'] ?? null,

            'source' =>
                $metadata['source'] ?? null,

            'created_at' =>
                $record->created_at?->toIso8601String(),
        ];
    }
}