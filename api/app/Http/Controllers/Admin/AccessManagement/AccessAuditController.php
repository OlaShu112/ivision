<?php

namespace App\Http\Controllers\Admin\AccessManagement;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AccessAuditController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Authorisation
    |--------------------------------------------------------------------------
    */

    private function authorizeAccess(
        Request $request
    ): void {

        abort_unless(
            config('access_management.enabled', false),
            403
        );

        Gate::forUser($request->user())->authorize(
            'platform.access.audit.view'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Base Audit Query
    |--------------------------------------------------------------------------
    */

    private function query()
    {
        return DB::table('platform_access_audits as audit')

            ->leftJoin(
                'users as administrator',
                'administrator.id',
                '=',
                'audit.administrator_id'
            )

            ->select([
                'audit.id',
                'audit.administrator_id',
                'administrator.name as administrator_name',
                'audit.action',
                'audit.subject_type',
                'audit.subject_id',
                'audit.reason',
                'audit.created_at',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Audit Directory
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request
    ): JsonResponse {

        $this->authorizeAccess($request);

        $filters = $request->validate([

            'search' => [
                'nullable',
                'string',
                'max:150',
            ],

            'action' => [
                'nullable',
                'string',
                'max:100',
            ],

            'subject_type' => [
                'nullable',
                'string',
                'max:100',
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

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],

        ]);

        $query = $this->query();

        $search = trim(
            $filters['search'] ?? ''
        );

        if ($search !== '') {

            $query->where(function ($query) use ($search) {

                $query
                    ->where(
                        'audit.action',
                        'like',
                        '%' . $search . '%'
                    )
                    ->orWhere(
                        'audit.reason',
                        'like',
                        '%' . $search . '%'
                    )
                    ->orWhere(
                        'administrator.name',
                        'like',
                        '%' . $search . '%'
                    )
                    ->orWhere(
                        'audit.subject_type',
                        'like',
                        '%' . $search . '%'
                    );
            });
        }

        foreach ([
            'action',
            'subject_type',
            'administrator_id',
        ] as $field) {

            if (!empty($filters[$field])) {

                $query->where(
                    'audit.' . $field,
                    $filters[$field]
                );
            }
        }

        if (!empty($filters['date_from'])) {

            $query->whereDate(
                'audit.created_at',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {

            $query->whereDate(
                'audit.created_at',
                '<=',
                $filters['date_to']
            );
        }

        $records = $query

            ->orderByDesc('audit.created_at')

            ->orderByDesc('audit.id')

            ->paginate(
                $filters['per_page'] ?? 20
            );

        $statistics = [

            'total' => DB::table(
                'platform_access_audits'
            )->count(),

            'today' => DB::table(
                'platform_access_audits'
            )->whereDate(
                'created_at',
                today()
            )->count(),

            'administrators' => DB::table(
                'platform_access_audits'
            )->distinct()
                ->count('administrator_id'),

            'action_types' => DB::table(
                'platform_access_audits'
            )->distinct()
                ->count('action'),

        ];

        return response()->json([

            'data' => $records->items(),

            'statistics' => $statistics,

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

        ])->header(
            'Cache-Control',
            'no-store, private'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Protect Sensitive Snapshot Fields
    |--------------------------------------------------------------------------
    */

    private function redactSnapshot(
        mixed $value
    ): mixed {

        if (!is_array($value)) {

            return $value;
        }

        foreach ($value as $key => $item) {

            if (
                is_string($key) &&
                preg_match(
                    '/password|secret|token|recovery.?code|authorization|cookie|credential|api.?key|private.?key/i',
                    $key
                )
            ) {

                $value[$key] = '[REDACTED]';

                continue;
            }

            $value[$key] =
                $this->redactSnapshot($item);
        }

        return $value;
    }

    private function decodeSnapshot(
        ?string $value
    ): mixed {

        if ($value === null) {

            return null;
        }

        $decoded = json_decode(
            $value,
            true
        );

        if (json_last_error() !== JSON_ERROR_NONE) {

            return '[Snapshot unavailable]';
        }

        return is_array($decoded)

            ? $this->redactSnapshot($decoded)

            : '[Snapshot unavailable]';
    }

    /*
    |--------------------------------------------------------------------------
    | Individual Audit Record
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        int $auditId
    ): JsonResponse {

        $this->authorizeAccess($request);

        $record = $this->query()

            ->addSelect([
                'audit.before',
                'audit.after',
                'audit.ip_address',
                'audit.user_agent',
            ])

            ->where('audit.id', $auditId)

            ->first();

        abort_unless(
            $record,
            404,
            'Audit record not found.'
        );

        $record->before =
            $this->decodeSnapshot($record->before);

        $record->after =
            $this->decodeSnapshot($record->after);

        return response()->json([

            'data' => $record,

        ])->header(
            'Cache-Control',
            'no-store, private'
        );
    }
}