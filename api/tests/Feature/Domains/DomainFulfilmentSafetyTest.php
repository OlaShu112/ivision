<?php

namespace Tests\Feature\Domains;

use Tests\TestCase;
use App\Models\DomainPayment;
use App\Models\DomainRefund;
use App\Models\DomainRegistrationAttempt;
use App\Services\Domains\Fulfilment\DomainRegistrationService;
use App\Services\Domains\Fulfilment\DomainRefundService;
use App\Services\Domains\Fulfilment\DomainOrderLifecycleService;
use App\Services\Domains\Fulfilment\DomainRegistrarCostGuard;
use App\Services\Domains\Fulfilment\DomainFinanceSettlementService;
use App\Services\Domains\Fulfilment\DomainOwnershipConfirmationService;
use App\Services\Domains\Fulfilment\DomainRegistrationRecoveryService;
use App\Services\Domains\Fulfilment\DomainRefundRecoveryService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use DomainException;

class DomainFulfilmentSafetyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame(
            'testing',
            app()->environment()
        );

        $this->assertSame(
            'pgsql',
            DB::connection()->getDriverName()
        );

        $identity = DB::selectOne(
            'SELECT current_database() AS database_name,
                    current_user AS database_user'
        );

        $this->assertSame(
            'ivision_testing',
            $identity->database_name
        );

        $this->assertSame(
            'ivision_test',
            $identity->database_user
        );

        Http::preventStrayRequests();

        config([
            'domain-fulfilment.scheduler_enabled' => false,
            'domain-fulfilment.automatic_registration' => false,
            'domain-fulfilment.automatic_refunds' => false,
        ]);
    }

    public function test_all_fulfilment_services_resolve(): void
    {
        $services = [
            DomainRegistrationService::class,
            DomainRefundService::class,
            DomainOrderLifecycleService::class,
            DomainRegistrarCostGuard::class,
            DomainFinanceSettlementService::class,
            DomainOwnershipConfirmationService::class,
            DomainRegistrationRecoveryService::class,
            DomainRefundRecoveryService::class,
        ];

        foreach ($services as $service) {
            $this->assertInstanceOf(
                $service,
                app($service)
            );
        }
    }

    public function test_automation_is_disabled(): void
    {
        $this->assertFalse(
            config('domain-fulfilment.scheduler_enabled')
        );

        $this->assertFalse(
            config('domain-fulfilment.automatic_registration')
        );

        $this->assertFalse(
            config('domain-fulfilment.automatic_refunds')
        );
    }

    public function test_encryption_round_trip(): void
    {
        $original = 'ivision-domain-encryption-test';

        $encrypted = Crypt::encryptString($original);

        $this->assertNotSame(
            $original,
            $encrypted
        );

        $this->assertSame(
            $original,
            Crypt::decryptString($encrypted)
        );
    }

    public function test_valid_registrar_ownership(): void
    {
        $service = app(
            DomainOwnershipConfirmationService::class
        );

        $result = $service->parseOwnership(
            $this->ownershipResponse(),
            'example.com',
            '123456',
            'testaccount'
        );

        $this->assertTrue(
            $result['ownership_verified']
        );

        $this->assertSame(
            '123456',
            $result['registrar_domain_id']
        );
    }

    public function test_wrong_registrar_account_is_rejected(): void
    {
        $this->expectException(DomainException::class);

        app(
            DomainOwnershipConfirmationService::class
        )->parseOwnership(
            $this->ownershipResponse(),
            'example.com',
            '123456',
            'wrongaccount'
        );
    }

    public function test_wrong_registrar_domain_id_is_rejected(): void
    {
        $this->expectException(DomainException::class);

        app(
            DomainOwnershipConfirmationService::class
        )->parseOwnership(
            $this->ownershipResponse(),
            'example.com',
            '999999',
            'testaccount'
        );
    }

    public function test_wrong_domain_name_is_rejected(): void
    {
        $this->expectException(DomainException::class);

        app(
            DomainOwnershipConfirmationService::class
        )->parseOwnership(
            $this->ownershipResponse(),
            'wrong.com',
            '123456',
            'testaccount'
        );
    }

    public function test_registration_recovery_requires_evidence(): void
    {
        $attempt = new DomainRegistrationAttempt();

        $attempt->forceFill([
            'domain_name' => 'example.com',
            'registrar_domain_id' => '123456',
            'registrar_order_id' => '654321',
            'registrar_transaction_id' => '987654',
        ]);

        $service = app(
            DomainRegistrationRecoveryService::class
        );

        $this->assertFalse(
            $service->hasSuccessfulEvidence($attempt)
        );

        $attempt->forceFill([
            'response_snapshot' => [
                'domain_name' => 'example.com',
                'registrar_domain_id' => '123456',
                'registrar_order_id' => '654321',
                'registrar_transaction_id' => '987654',
            ],
        ]);

        $this->assertTrue(
            $service->hasSuccessfulEvidence($attempt)
        );

        $attempt->forceFill([
            'response_snapshot' => [
                'domain_name' => 'wrong.com',
                'registrar_domain_id' => '123456',
                'registrar_order_id' => '654321',
                'registrar_transaction_id' => '987654',
            ],
        ]);

        $this->assertFalse(
            $service->hasSuccessfulEvidence($attempt)
        );
    }

    public function test_refund_identity_validation(): void
    {
        $refund = new DomainRefund();

        $refund->forceFill([
            'reference' => 'refund-reference',
            'amount_minor' => 1299,
        ]);

        $payment = new DomainPayment();

        $payment->forceFill([
            'reference' => 'payment-reference',
            'stripe_charge_id' => 'ch_test123',
        ]);

        $result = (object) [
            'id' => 're_test123',
            'charge' => 'ch_test123',
            'amount' => 1299,
            'currency' => 'gbp',
            'metadata' => (object) [
                'purchase_type' => 'domain',
                'domain_refund_reference' =>
                    'refund-reference',
                'domain_payment_reference' =>
                    'payment-reference',
            ],
        ];

        $service = app(
            DomainRefundRecoveryService::class
        );

        $this->assertTrue(
            $service->matchesRefund(
                $result,
                $refund,
                $payment
            )
        );

        $result->amount = 999;

        $this->assertFalse(
            $service->matchesRefund(
                $result,
                $refund,
                $payment
            )
        );

        $result->amount = 1299;
        $result->charge = 'ch_wrong';

        $this->assertFalse(
            $service->matchesRefund(
                $result,
                $refund,
                $payment
            )
        );

        $result->charge = 'ch_test123';
        $result->currency = 'usd';

        $this->assertFalse(
            $service->matchesRefund(
                $result,
                $refund,
                $payment
            )
        );
    }

    private function ownershipResponse(): \SimpleXMLElement
    {
        $created = now('UTC')->format('m/d/Y');

        $expires = now('UTC')
            ->addYear()
            ->format('m/d/Y');

        return new \SimpleXMLElement(
            '<ApiResponse Status="OK">
                <CommandResponse>
                    <DomainGetInfoResult
                        Status="Ok"
                        ID="123456"
                        DomainName="example.com"
                        OwnerName="testaccount"
                        IsOwner="true">
                        <DomainDetails>
                            <CreatedDate>'
                                . $created .
                            '</CreatedDate>
                            <ExpiredDate>'
                                . $expires .
                            '</ExpiredDate>
                        </DomainDetails>
                        <Whoisguard Enabled="False"/>
                    </DomainGetInfoResult>
                </CommandResponse>
            </ApiResponse>'
        );
    }
}
