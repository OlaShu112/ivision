<?php

namespace Tests\Feature\WebsiteTemplates;

use App\Services\Finance\WebsiteTemplateSettlementContext;
use App\Services\Finance\WebsiteTemplateSettlementScope;
use App\Services\Finance\WebsiteTemplateSettlementService;
use App\Services\Finance\PlatformInvoiceService;
use App\Services\Finance\PlatformTransactionService;
use App\Services\WebsiteTemplateEntitlementService;
use App\Services\WebsiteTemplatePurchaseService;
use Illuminate\Support\Facades\DB;
use LogicException;
use ReflectionClass;
use Tests\TestCase;

class SettlementSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame(
            'testing',
            app()->environment()
        );

        $this->assertSame(
            'ivision_settlement_testing',
            DB::connection()->getDatabaseName()
        );
    }

    public function test_settlement_scope_is_initially_inactive(): void
    {
        $this->assertFalse(
            WebsiteTemplateSettlementScope::isActive()
        );
    }

    public function test_missing_settlement_scope_is_rejected(): void
    {
        $this->expectException(
            LogicException::class
        );

        WebsiteTemplateSettlementScope::requireContext();
    }

    public function test_unregistered_context_is_rejected(): void
    {
        $reflection = new ReflectionClass(
            WebsiteTemplateSettlementContext::class
        );

        $context =
            $reflection->newInstanceWithoutConstructor();

        $this->expectException(
            LogicException::class
        );

        WebsiteTemplateSettlementScope::assertActive(
            $context
        );
    }

    public function test_settlement_gates_remain_disabled(): void
    {
        $coordinator = app(
            WebsiteTemplateSettlementService::class
        );

        $purchase = app(
            WebsiteTemplatePurchaseService::class
        );

        $invoice = app(
            PlatformInvoiceService::class
        );

        $transaction = app(
            PlatformTransactionService::class
        );

        $entitlement = app(
            WebsiteTemplateEntitlementService::class
        );

        $this->assertFalse(
            $coordinator->isSettlementEnabled()
        );

        $this->assertFalse(
            $purchase->isPurchaseSettlementUpdateEnabled()
        );

        $this->assertFalse(
            $invoice->isInvoiceSettlementInterfaceEnabled()
        );

        $this->assertFalse(
            $transaction->isFinancialSettlementInterfaceEnabled()
        );

        $this->assertFalse(
            $entitlement->isPurchasedLicenseSettlementInterfaceEnabled()
        );
    }
}