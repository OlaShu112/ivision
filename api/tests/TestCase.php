<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Contracts\Console\Kernel;
use RuntimeException;
use Illuminate\Support\Facades\Http;
use Stripe\ApiRequestor;
use Tests\Support\Stripe\BlockedStripeHttpClient;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        /*
        |--------------------------------------------------------------------------
        | Block Unexpected Stripe Network Requests
        |--------------------------------------------------------------------------
        */

        $stripeHttpClient = new BlockedStripeHttpClient();

        ApiRequestor::setHttpClient(
            $stripeHttpClient
        );

        ApiRequestor::setStreamingHttpClient(
            $stripeHttpClient
        );

        $app = require __DIR__ . '/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        $connection = $app['config']->get(
            'database.default'
        );

        $database = $app['config']->get(
            "database.connections.{$connection}.database"
        );

        $username = $app['config']->get(
            "database.connections.{$connection}.username"
        );

        $databaseUrl = $app['config']->get(
            "database.connections.{$connection}.url"
        );

        if (!$app->environment('testing')) {
            throw new RuntimeException(
                'Tests must run in the testing environment.'
            );
        }

        if ($connection !== 'pgsql') {
            throw new RuntimeException(
                'IVISION tests require the PostgreSQL connection.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | IVISION Approved Testing Databases
        |--------------------------------------------------------------------------
        */

        $allowedTestingDatabases = [
            'ivision_testing',
            'ivision_settlement_testing',
        ];

        if (!in_array($database, $allowedTestingDatabases, true)) {
            throw new RuntimeException(
                'Unsafe database detected. Testing aborted.'
            );
        }

        if ($username !== 'ivision_test') {
            throw new RuntimeException(
                'Tests must use the dedicated testing account.'
            );
        }

        if (!empty($databaseUrl)) {
            throw new RuntimeException(
                'Database URL overrides are prohibited during testing.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | PostgreSQL Connection Safety
        |--------------------------------------------------------------------------
        */

        $databaseConnection = $app['db']->connection();

        if ($databaseConnection->getDriverName() !== 'pgsql') {
            throw new RuntimeException(
                'Unsafe database driver detected.'
            );
        }

        $identity = $databaseConnection->selectOne(
            'SELECT current_database() AS database_name,
                    current_user AS database_user,
                    session_user AS session_username'
        );

        if (
            $identity->database_name !== $database
            || !in_array(
                $identity->database_name,
                $allowedTestingDatabases,
                true
            )
            || $identity->database_user !== 'ivision_test'
            || $identity->session_username !== 'ivision_test'
        ) {
            throw new RuntimeException(
                'Unsafe PostgreSQL connection. Testing aborted.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | External Service Safety
        |--------------------------------------------------------------------------
        */

        if (
            $app['config']->get('services.stripe.secret')
                !== 'sk_test_ivision_disabled'
            || $app['config']->get('stripe.secret')
                !== 'sk_test_ivision_disabled'
        ) {
            throw new RuntimeException(
                'Unsafe Stripe credentials detected. Testing aborted.'
            );
        }

        if (
            $app['config']->get(
                'finance.live_operations_enabled'
            ) !== false
        ) {
            throw new RuntimeException(
                'Live finance operations must remain disabled during testing.'
            );
        }

        Http::preventStrayRequests();

        return $app;
    }
}