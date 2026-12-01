<?php

namespace Tests\Feature\International;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use App\Services\Currency\InternationalAuditService;

class InternationalAuditTest extends InternationalTestCase
{
    /*
    |--------------------------------------------------------------------------
    | Create International Audit Fixture
    |--------------------------------------------------------------------------
    */

    protected function createInternationalAudit(
        User $administrator
    ): AuditLog {
        $currency = $this->currency('NGN');

        $service = app(
            InternationalAuditService::class
        );

        $before = $service->snapshot(
            $currency
        );

        $currency->symbol = '₦';

        $currency->save();

        $reason = $this->uniqueReason();

        $service->record(
            administrator: $administrator,

            action: 'international.currency.updated',

            record: $currency,

            before: $before,

            reason: $reason
        );

        return AuditLog::query()
            ->where(
                'action',
                'international.currency.updated'
            )
            ->where(
                'user_id',
                $administrator->id
            )
            ->where(
                'entity_id',
                $currency->id
            )
            ->latest('id')
            ->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | Authentication and Permission Tests
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_access_audit_history(): void
    {
        $this->getJson(
            self::BASE_URL . '/audit-logs'
        )->assertUnauthorized();
    }

    public function test_administrator_without_permission_cannot_access_audit_history(): void
    {
        $administrator = $this->administrator();

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/audit-logs'
        )->assertForbidden();
    }

    public function test_authorised_administrator_can_view_audit_history(): void
    {
        $administrator = $this->administrator([
            'international.audit.view',
        ]);

        $record = $this->createInternationalAudit(
            $administrator
        );

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL
                . '/audit-logs?administrator_id='
                . $administrator->id
        )
            ->assertOk()
            ->assertJsonFragment([
                'id' => $record->id,

                'action' =>
                    'international.currency.updated',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Audit Record Integrity
    |--------------------------------------------------------------------------
    */

    public function test_audit_details_include_previous_and_updated_values(): void
    {
        $administrator = $this->administrator([
            'international.audit.view',
        ]);

        $record = $this->createInternationalAudit(
            $administrator
        );

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL
                . '/audit-logs/'
                . $record->id
        )
            ->assertOk()
            ->assertJsonPath(
                'data.before.symbol',
                'NGN'
            )
            ->assertJsonPath(
                'data.after.symbol',
                '₦'
            )
            ->assertJsonPath(
                'data.reason',
                $record->metadata['reason']
            )
            ->assertJsonPath(
                'data.administrator_id',
                $administrator->id
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Audit Module Isolation
    |--------------------------------------------------------------------------
    */

    public function test_unrelated_audit_records_are_excluded(): void
    {
        $administrator = $this->administrator([
            'international.audit.view',
        ]);

        app(AuditService::class)->record(
            action: 'finance.test.operation',

            userId: $administrator->id,

            entityType: 'invoice',

            entityId: 1,

            metadata: [
                'module' => 'finance',
            ]
        );

        $unrelated = AuditLog::query()
            ->where(
                'action',
                'finance.test.operation'
            )
            ->where(
                'user_id',
                $administrator->id
            )
            ->latest('id')
            ->firstOrFail();

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL
                . '/audit-logs?administrator_id='
                . $administrator->id
        )
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->getJson(
            self::BASE_URL
                . '/audit-logs/'
                . $unrelated->id
        )->assertNotFound();
    }

    /*
    |--------------------------------------------------------------------------
    | Filtering and Pagination
    |--------------------------------------------------------------------------
    */

    public function test_audit_history_supports_action_filtering(): void
    {
        $administrator = $this->administrator([
            'international.audit.view',
        ]);

        $this->createInternationalAudit(
            $administrator
        );

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL
                . '/audit-logs'
                . '?action=international.currency.updated'
                . '&administrator_id='
                . $administrator->id
        )
            ->assertOk()
            ->assertJsonPath(
                'meta.total',
                1
            );
    }

    public function test_invalid_audit_action_filter_is_rejected(): void
    {
        $administrator = $this->administrator([
            'international.audit.view',
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL
                . '/audit-logs?action=finance.test'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('action');
    }

    public function test_audit_pagination_is_limited(): void
    {
        $administrator = $this->administrator([
            'international.audit.view',
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL
                . '/audit-logs?per_page=1000'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                'per_page'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Historical Record Protection
    |--------------------------------------------------------------------------
    */

    public function test_audit_records_cannot_be_deleted_through_api(): void
    {
        $administrator = $this->administrator([
            'international.audit.view',
        ]);

        $record = $this->createInternationalAudit(
            $administrator
        );

        $this->authenticate($administrator);

        $this->deleteJson(
            self::BASE_URL
                . '/audit-logs/'
                . $record->id
        )->assertStatus(405);

        $this->assertDatabaseHas(
            'audit_logs',
            [
                'id' => $record->id,
            ]
        );
    }

    public function test_audit_records_cannot_be_updated_through_api(): void
    {
        $administrator = $this->administrator([
            'international.audit.view',
        ]);

        $record = $this->createInternationalAudit(
            $administrator
        );

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/audit-logs/'
                . $record->id,
            [
                'metadata' => [
                    'reason' => 'Modified reason',
                ],
            ]
        )->assertStatus(405);

        $this->assertSame(
            $record->metadata,
            $record->fresh()->metadata
        );
    }
}