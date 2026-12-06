
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | IVISION Website Template Settlement Integrity
    |--------------------------------------------------------------------------
    |
    | Add database-level protection against duplicate
    | payments, invoices, licences and financial records.
    |
    | Supports PostgreSQL and MariaDB.
    | Existing business records must remain unchanged.
    |
    */

    public function up(): void
    {
        $this->ensureSupportedDatabase();

        $this->ensureRequiredTables();

        $this->ensureNoDuplicateRecords();

        $driver = DB::connection()->getDriverName();

        /*
        |--------------------------------------------------------------------------
        | Unique Stripe Charge
        |--------------------------------------------------------------------------
        */

        if (!$this->hasIndex(
            'website_template_purchases',
            'wt_purchase_charge_unique'
        )) {
            Schema::table(
                'website_template_purchases',
                function (Blueprint $table) {
                    $table->unique(
                        'stripe_charge_id',
                        'wt_purchase_charge_unique'
                    );
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | One Platform Invoice Per Purchase
        |--------------------------------------------------------------------------
        */

        if (!$this->hasIndex(
            'website_template_purchases',
            'wt_purchase_invoice_unique'
        )) {
            Schema::table(
                'website_template_purchases',
                function (Blueprint $table) {
                    $table->unique(
                        'platform_invoice_id',
                        'wt_purchase_invoice_unique'
                    );
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | One Purchased Licence Per Purchase
        |--------------------------------------------------------------------------
        */

        if (!$this->hasIndex(
            'website_template_licenses',
            'wt_license_purchase_unique'
        )) {
            Schema::table(
                'website_template_licenses',
                function (Blueprint $table) {
                    $table->unique(
                        'website_template_purchase_id',
                        'wt_license_purchase_unique'
                    );
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Generated Financial Settlement Columns
        |--------------------------------------------------------------------------
        |
        | These generated columns identify only the initial
        | website-template revenue and processing-fee records.
        |
        | All unrelated financial transaction types return NULL
        | and remain unaffected by the unique indexes.
        |
        */

        if ($driver === 'pgsql') {
            $this->addPostgreSqlSettlementColumns();
        } else {
            $this->addMariaDbSettlementColumns();
        }

        /*
        |--------------------------------------------------------------------------
        | Unique Initial Revenue Record
        |--------------------------------------------------------------------------
        */

        if (!$this->hasIndex(
            'platform_transactions',
            'wt_settlement_revenue_unique'
        )) {
            Schema::table(
                'platform_transactions',
                function (Blueprint $table) {
                    $table->unique(
                        'wt_settlement_revenue_purchase_id',
                        'wt_settlement_revenue_unique'
                    );
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Unique Initial Processing Fee
        |--------------------------------------------------------------------------
        */

        if (!$this->hasIndex(
            'platform_transactions',
            'wt_settlement_fee_unique'
        )) {
            Schema::table(
                'platform_transactions',
                function (Blueprint $table) {
                    $table->unique(
                        'wt_settlement_fee_purchase_id',
                        'wt_settlement_fee_unique'
                    );
                }
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PostgreSQL Generated Columns
    |--------------------------------------------------------------------------
    */

    private function addPostgreSqlSettlementColumns(): void
    {
        if (!Schema::hasColumn(
            'platform_transactions',
            'wt_settlement_revenue_purchase_id'
        )) {
            DB::statement("
                ALTER TABLE platform_transactions
                ADD COLUMN wt_settlement_revenue_purchase_id BIGINT
                GENERATED ALWAYS AS (
                    CASE
                        WHEN source_type = 'website_template_purchase'
                        AND type = 'service_payment'
                        THEN source_id::BIGINT
                        ELSE NULL
                    END
                ) STORED
            ");
        }

        if (!Schema::hasColumn(
            'platform_transactions',
            'wt_settlement_fee_purchase_id'
        )) {
            DB::statement("
                ALTER TABLE platform_transactions
                ADD COLUMN wt_settlement_fee_purchase_id BIGINT
                GENERATED ALWAYS AS (
                    CASE
                        WHEN source_type = 'website_template_purchase'
                        AND type = 'processing_fee'
                        THEN source_id::BIGINT
                        ELSE NULL
                    END
                ) STORED
            ");
        }
    }

    /*
    |--------------------------------------------------------------------------
    | MariaDB Generated Columns
    |--------------------------------------------------------------------------
    */

    private function addMariaDbSettlementColumns(): void
    {
        if (!Schema::hasColumn(
            'platform_transactions',
            'wt_settlement_revenue_purchase_id'
        )) {
            DB::statement("
                ALTER TABLE platform_transactions
                ADD COLUMN wt_settlement_revenue_purchase_id
                BIGINT UNSIGNED
                GENERATED ALWAYS AS (
                    CASE
                        WHEN source_type = 'website_template_purchase'
                        AND type = 'service_payment'
                        THEN source_id
                        ELSE NULL
                    END
                ) PERSISTENT
            ");
        }

        if (!Schema::hasColumn(
            'platform_transactions',
            'wt_settlement_fee_purchase_id'
        )) {
            DB::statement("
                ALTER TABLE platform_transactions
                ADD COLUMN wt_settlement_fee_purchase_id
                BIGINT UNSIGNED
                GENERATED ALWAYS AS (
                    CASE
                        WHEN source_type = 'website_template_purchase'
                        AND type = 'processing_fee'
                        THEN source_id
                        ELSE NULL
                    END
                ) PERSISTENT
            ");
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Database Compatibility
    |--------------------------------------------------------------------------
    */

    private function ensureSupportedDatabase(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            $result = DB::selectOne(
                'SELECT version() AS database_version'
            );

            $version = (string) (
                $result->database_version ?? ''
            );

            if (stripos($version, 'PostgreSQL') === false) {
                throw new RuntimeException(
                    'A compatible PostgreSQL database is required.'
                );
            }

            return;
        }

        if ($driver === 'mysql') {
            $result = DB::selectOne(
                'SELECT VERSION() AS database_version'
            );

            $version = (string) (
                $result->database_version ?? ''
            );

            if (stripos($version, 'MariaDB') === false) {
                throw new RuntimeException(
                    'This migration requires MariaDB or PostgreSQL.'
                );
            }

            return;
        }

        throw new RuntimeException(
            'This migration supports PostgreSQL and MariaDB only.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Required Existing Tables
    |--------------------------------------------------------------------------
    */

    private function ensureRequiredTables(): void
    {
        $tables = [
            'website_template_purchases',
            'website_template_licenses',
            'platform_transactions',
            'platform_invoices',
            'audit_logs',
        ];

        foreach ($tables as $table) {
            if (!Schema::hasTable($table)) {
                throw new RuntimeException(
                    "Required settlement table missing: {$table}"
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Existing Duplicate Protection
    |--------------------------------------------------------------------------
    |
    | Never automatically delete, merge or modify
    | conflicting financial records.
    |
    */

    private function ensureNoDuplicateRecords(): void
    {
        $checks = [
            [
                'website_template_purchases',
                'stripe_charge_id',
            ],
            [
                'website_template_purchases',
                'platform_invoice_id',
            ],
            [
                'website_template_licenses',
                'website_template_purchase_id',
            ],
        ];

        foreach ($checks as [$table, $column]) {
            $duplicate = DB::table($table)
                ->select($column)
                ->whereNotNull($column)
                ->groupBy($column)
                ->havingRaw('COUNT(*) > 1')
                ->first();

            if ($duplicate !== null) {
                throw new RuntimeException(
                    "Duplicate records detected: {$table}.{$column}. "
                    . 'Manual reconciliation is required.'
                );
            }
        }

        /*
         * A purchase must not have multiple revenue
         * or initial processing-fee records, even
         * across different payment environments.
         */

        $duplicateFinancialRecord =
            DB::table('platform_transactions')
                ->select('source_id', 'type')
                ->where(
                    'source_type',
                    'website_template_purchase'
                )
                ->whereIn('type', [
                    'service_payment',
                    'processing_fee',
                ])
                ->groupBy('source_id', 'type')
                ->havingRaw('COUNT(*) > 1')
                ->first();

        if ($duplicateFinancialRecord !== null) {
            throw new RuntimeException(
                'Duplicate website template financial records require reconciliation.'
            );
        }

        $invalidFinancialRecord =
            DB::table('platform_transactions')
                ->where(
                    'source_type',
                    'website_template_purchase'
                )
                ->whereIn('type', [
                    'service_payment',
                    'processing_fee',
                ])
                ->where(function ($query) {
                    $query->whereNull('source_id')
                        ->orWhere('source_id', 0);
                })
                ->exists();

        if ($invalidFinancialRecord) {
            throw new RuntimeException(
                'Website template financial records contain invalid purchase identifiers.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Existing Database Index Inspection
    |--------------------------------------------------------------------------
    */

    private function hasIndex(
        string $table,
        string $index
    ): bool {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            return DB::table('pg_indexes')
                ->whereRaw('schemaname = current_schema()')
                ->where('tablename', $table)
                ->where('indexname', $index)
                ->exists();
        }

        return DB::table('information_schema.STATISTICS')
            ->where(
                'TABLE_SCHEMA',
                DB::connection()->getDatabaseName()
            )
            ->where('TABLE_NAME', $table)
            ->where('INDEX_NAME', $index)
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Integrity Protection
    |--------------------------------------------------------------------------
    |
    | Automatic reversal is intentionally prohibited.
    | Financial constraints require a reviewed
    | database change procedure before removal.
    |
    */

    public function down(): void
    {
        throw new RuntimeException(
            'Automatic removal of IVISION financial settlement protections is prohibited.'
        );
    }
};
