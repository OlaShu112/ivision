<?php

namespace App\Services\AccessManagement;

use App\Models\User;

use Illuminate\Support\Facades\DB;

use LogicException;

class AccessAuditService
{
    public function record(
        User $administrator,
        string $action,
        string $subjectType,
        int $subjectId,
        ?array $before,
        ?array $after,
        string $reason
    ): void {

        if (DB::transactionLevel() < 1) {
            throw new LogicException(
                'Access audit events require a database transaction.'
            );
        }

        $reason = trim($reason);

        if (
            mb_strlen($reason) < 5 ||
            mb_strlen($reason) > 500
        ) {
            throw new LogicException(
                'A valid administrative reason is required.'
            );
        }

        DB::table('platform_access_audits')->insert([
            'administrator_id' => $administrator->id,

            'action' => $action,

            'subject_type' => $subjectType,

            'subject_id' => $subjectId,

            'before' => $before === null
                ? null
                : json_encode(
                    $before,
                    JSON_THROW_ON_ERROR
                ),

            'after' => $after === null
                ? null
                : json_encode(
                    $after,
                    JSON_THROW_ON_ERROR
                ),

            'reason' => $reason,

            'ip_address' => app()->runningInConsole()
                ? null
                : request()->ip(),

            'user_agent' => app()->runningInConsole()
                ? null
                : mb_substr(
                    request()->userAgent() ?? '',
                    0,
                    1000
                ),

            'created_at' => now(),
        ]);
    }
}