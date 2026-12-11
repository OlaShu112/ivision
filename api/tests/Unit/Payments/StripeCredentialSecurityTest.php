<?php

namespace Tests\Unit\Payments;

use App\Http\Middleware\EnsureStripeCredentialSecurity;
use App\Services\Payments\PlatformStripeCredentialService;
use Illuminate\Http\Request;
use RuntimeException;
use Tests\TestCase;

class StripeCredentialSecurityTest extends TestCase
{
    public function test_test_environment_is_resolved(): void
    {
        config(['finance.default_livemode' => false]);

        $service = app(
            PlatformStripeCredentialService::class
        );

        $this->assertSame('test', $service->environment());
        $this->assertFalse($service->isLiveMode());
    }

    public function test_live_environment_is_resolved(): void
    {
        config(['finance.default_livemode' => true]);

        $service = app(
            PlatformStripeCredentialService::class
        );

        $this->assertSame('live', $service->environment());
        $this->assertTrue($service->isLiveMode());
    }

    public function test_test_key_is_accepted_for_test(): void
    {
        $service = app(
            PlatformStripeCredentialService::class
        );

        $service->validateSecretKey(
            'sk_test_unit_test_only',
            'test'
        );

        $this->assertTrue(true);
    }

    public function test_live_key_is_accepted_for_live(): void
    {
        $service = app(
            PlatformStripeCredentialService::class
        );

        $service->validateSecretKey(
            'sk_live_unit_test_only',
            'live'
        );

        $this->assertTrue(true);
    }

    public function test_live_key_is_rejected_for_test(): void
    {
        $this->expectException(RuntimeException::class);

        app(PlatformStripeCredentialService::class)
            ->validateSecretKey(
                'sk_live_unit_test_only',
                'test'
            );
    }

    public function test_test_key_is_rejected_for_live(): void
    {
        $this->expectException(RuntimeException::class);

        app(PlatformStripeCredentialService::class)
            ->validateSecretKey(
                'sk_test_unit_test_only',
                'live'
            );
    }

    public function test_unknown_environment_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);

        app(PlatformStripeCredentialService::class)
            ->validateSecretKey(
                'sk_test_unit_test_only',
                'unknown'
            );
    }

    public function test_status_does_not_expose_credentials(): void
    {
        config([
            'finance.default_livemode' => false,
            'stripe.secret' => 'sk_test_private_example',
            'stripe.key' => 'pk_test_private_example',
            'stripe.webhook_secret' => 'whsec_private_example',
        ]);

        $status = app(
            PlatformStripeCredentialService::class
        )->status();

        $json = json_encode($status);

        $this->assertStringNotContainsString(
            'sk_test_private_example',
            $json
        );

        $this->assertStringNotContainsString(
            'pk_test_private_example',
            $json
        );

        $this->assertStringNotContainsString(
            'whsec_private_example',
            $json
        );

        $this->assertTrue($status['environment_matches']);
    }

    public function test_mismatched_runtime_key_is_reported(): void
    {
        config([
            'finance.default_livemode' => false,
            'stripe.secret' => 'sk_live_unit_test_only',
        ]);

        $status = app(
            PlatformStripeCredentialService::class
        )->status();

        $this->assertFalse($status['environment_matches']);
    }

    public function test_debug_mode_blocks_credential_submission(): void
    {
        config(['app.debug' => true]);

        $request = Request::create(
            '/api/admin/finance/settings/stripe',
            'PUT'
        );

        $response = app(
            EnsureStripeCredentialSecurity::class
        )->handle(
            $request,
            fn () => response()->json(['allowed' => true])
        );

        $this->assertSame(403, $response->getStatusCode());
    }

    public function test_configuration_reads_remain_available(): void
    {
        config(['app.debug' => true]);

        $request = Request::create(
            '/api/admin/finance/settings/stripe',
            'GET'
        );

        $response = app(
            EnsureStripeCredentialSecurity::class
        )->handle(
            $request,
            fn () => response()->json(['allowed' => true])
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control')
        );
    }

    public function test_secure_configuration_submission_can_continue(): void
    {
        config(['app.debug' => false]);

        $request = Request::create(
            '/api/admin/finance/settings/stripe',
            'PUT'
        );

        $response = app(
            EnsureStripeCredentialSecurity::class
        )->handle(
            $request,
            fn () => response()->json(['allowed' => true])
        );

        $this->assertSame(200, $response->getStatusCode());
    }
}
