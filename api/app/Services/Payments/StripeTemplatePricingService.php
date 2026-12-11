<?php

namespace App\Services\Payments;

use App\Models\WebsiteTemplatePrice;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class StripeTemplatePricingService
{
    public function synchronise(
        WebsiteTemplatePrice $price
    ): void {
        if (
            $price->livemode
            || config('finance.default_livemode') !== false
            || config('finance.live_operations_enabled') !== false
        ) {
            throw ValidationException::withMessages([
                'stripe' => 'Only test-mode synchronisation is enabled.',
            ]);
        }

        if ($price->is_active || $price->hasPurchases()) {
            throw ValidationException::withMessages([
                'price' => 'This pricing record cannot be synchronised.',
            ]);
        }

        if ($price->price_minor <= 0) {
            return;
        }

        try {
            $client = app(
                PlatformStripeClientService::class
            )->client();

            $account = $client->accounts->retrieve();

            $namespace = hash(
                'sha256',
                config('app.url')
                . ':' . $account->id
                . ':' . $price->website_template_id
                . ':' . $price->id
                . ':' . $price->updated_at
            );

            if ($price->hasStripeProduct()) {
                $product = $client->products->retrieve(
                    $price->stripe_product_id
                );
            } else {
                $product = $client->products->create([
                    'name' => 'IVISION Website Template '
                        . $price->website_template_id,
                    'metadata' => [
                        'platform' => 'ivision',
                        'template_id' =>
                            (string) $price->website_template_id,
                        'local_price_id' => (string) $price->id,
                    ],
                ], [
                    'idempotency_key' =>
                        'ivision-product-' . $namespace,
                ]);
            }

            if ($product->livemode || !$product->active) {
                $this->invalidReference();
            }

            $price->stripe_product_id = $product->id;

            $price->stripe_price_id = $this->resolvePrice(
                $client,
                $price,
                $price->stripe_price_id,
                (int) $price->price_minor,
                $namespace . '-standard'
            );

            if (
                $price->sale_price_minor !== null
                && $price->sale_price_minor > 0
            ) {
                $price->stripe_sale_price_id =
                    $this->resolvePrice(
                        $client,
                        $price,
                        $price->stripe_sale_price_id,
                        (int) $price->sale_price_minor,
                        $namespace . '-promotion'
                    );
            }

        } catch (ApiErrorException $exception) {
            throw ValidationException::withMessages([
                'stripe' =>
                    'Stripe synchronisation failed. Check gateway configuration.',
            ]);
        }
    }

    private function resolvePrice(
        StripeClient $client,
        WebsiteTemplatePrice $price,
        ?string $reference,
        int $amount,
        string $key
    ): string {
        $currency = strtolower($price->currency);

        if ($reference) {
            $remote = $client->prices->retrieve($reference);
        } else {
            $remote = $client->prices->create([
                'product' => $price->stripe_product_id,
                'currency' => $currency,
                'unit_amount' => $amount,
                'metadata' => [
                    'platform' => 'ivision',
                    'local_price_id' => (string) $price->id,
                ],
            ], [
                'idempotency_key' =>
                    'ivision-price-' . $key,
            ]);
        }

        if (
            $remote->livemode
            || !$remote->active
            || $remote->type !== 'one_time'
            || $remote->currency !== $currency
            || $remote->unit_amount !== $amount
            || $remote->product !== $price->stripe_product_id
        ) {
            $this->invalidReference();
        }

        return $remote->id;
    }

    private function invalidReference(): never
    {
        throw ValidationException::withMessages([
            'stripe' =>
                'Stripe pricing references do not match the local pricing configuration.',
        ]);
    }
}
