<?php

namespace Tests\Unit\Domains;

use PHPUnit\Framework\TestCase;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

class DomainWebhookSignatureTest extends TestCase
{
    private function payload(): string
    {
        return json_encode([
            'id' => 'evt_ivision_test',
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'livemode' => false,
            'data' => [
                'object' => [
                    'id' => 'cs_test_ivision',
                    'object' => 'checkout.session',
                ],
            ],
        ], JSON_THROW_ON_ERROR);
    }

    private function signature(
        string $payload,
        string $secret,
        int $timestamp
    ): string {
        $hash = hash_hmac(
            'sha256',
            $timestamp . '.' . $payload,
            $secret
        );

        return 't=' . $timestamp . ',v1=' . $hash;
    }

    public function test_valid_signature(): void
    {
        $payload = $this->payload();

        $secret = 'whsec_ivision_unit_test';

        $event = Webhook::constructEvent(
            $payload,
            $this->signature($payload, $secret, time()),
            $secret,
            300
        );

        $this->assertSame(
            'evt_ivision_test',
            $event->id
        );
    }

    public function test_incorrect_secret_rejected(): void
    {
        $payload = $this->payload();

        $this->expectException(
            SignatureVerificationException::class
        );

        Webhook::constructEvent(
            $payload,
            $this->signature(
                $payload,
                'whsec_wrong',
                time()
            ),
            'whsec_correct',
            300
        );
    }

    public function test_modified_payload_rejected(): void
    {
        $payload = $this->payload();

        $secret = 'whsec_ivision_unit_test';

        $this->expectException(
            SignatureVerificationException::class
        );

        Webhook::constructEvent(
            $payload . ' ',
            $this->signature($payload, $secret, time()),
            $secret,
            300
        );
    }

    public function test_old_signature_rejected(): void
    {
        $payload = $this->payload();

        $secret = 'whsec_ivision_unit_test';

        $this->expectException(
            SignatureVerificationException::class
        );

        Webhook::constructEvent(
            $payload,
            $this->signature(
                $payload,
                $secret,
                time() - 600
            ),
            $secret,
            300
        );
    }
}
