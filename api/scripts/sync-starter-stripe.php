<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

$app->make(
    Illuminate\Contracts\Console\Kernel::class
)->bootstrap();

use App\Models\SubscriptionPlan;
use Stripe\StripeClient;

$secret = (string) config('stripe.secret');

if (!str_starts_with($secret, 'sk_live_')) {
    throw new RuntimeException(
        'Live Stripe configuration is required.'
    );
}

$stripe = new StripeClient($secret);

$plan = SubscriptionPlan::query()
    ->where('slug', 'starter')
    ->firstOrFail();

if (
    strtolower($plan->currency) !== 'gbp'
    || $plan->monthly_price_minor !== 1999
    || $plan->annual_price_minor !== 19999
) {
    throw new RuntimeException(
        'Unexpected Starter subscription pricing.'
    );
}

$productId = 'ivision_starter';

try {
    $product = $stripe->products->retrieve($productId);
} catch (\Stripe\Exception\InvalidRequestException $e) {
    if ($e->getStripeCode() !== 'resource_missing') {
        throw $e;
    }

    $product = $stripe->products->create([
        'id' => $productId,
        'name' => 'IVISION Starter',
        'description' => 'IVISION business subscription',
        'metadata' => [
            'platform' => 'ivision',
            'plan_slug' => 'starter',
        ],
    ], [
        'idempotency_key' => 'ivision-starter-product-v1',
    ]);
}

if (
    !$product->active
    || !$product->livemode
    || ($product->metadata->platform ?? null) !== 'ivision'
    || ($product->metadata->plan_slug ?? null) !== 'starter'
) {
    throw new RuntimeException(
        'Existing Stripe product requires review.'
    );
}

$prices = [];

foreach ([
    'monthly' => [
        'amount' => 1999,
        'interval' => 'month',
        'existing' => $plan->stripe_monthly_price_id,
    ],
    'annual' => [
        'amount' => 19999,
        'interval' => 'year',
        'existing' => $plan->stripe_annual_price_id,
    ],
] as $billing => $configuration) {

    $lookupKey = 'ivision_starter_'
        . $billing
        . '_gbp_'
        . $configuration['amount'];

    if ($configuration['existing']) {
        $price = $stripe->prices->retrieve(
            $configuration['existing']
        );
    } else {
        $existing = $stripe->prices->all([
            'lookup_keys' => [$lookupKey],
            'limit' => 1,
        ]);

        $price = $existing->data[0] ?? null;

        if (!$price) {
            $price = $stripe->prices->create([
                'product' => $product->id,
                'currency' => 'gbp',
                'unit_amount' => $configuration['amount'],
                'lookup_key' => $lookupKey,
                'recurring' => [
                    'interval' => $configuration['interval'],
                ],
                'metadata' => [
                    'platform' => 'ivision',
                    'plan_slug' => 'starter',
                    'billing_interval' => $billing,
                ],
            ], [
                'idempotency_key' => $lookupKey,
            ]);
        }
    }

    if (
        !$price->active
        || !$price->livemode
        || $price->product !== $product->id
        || $price->currency !== 'gbp'
        || $price->unit_amount !== $configuration['amount']
        || $price->type !== 'recurring'
        || $price->recurring->interval !==
            $configuration['interval']
        || $price->recurring->interval_count !== 1
        || $price->billing_scheme !== 'per_unit'
        || $price->recurring->usage_type !== 'licensed'
    ) {
        throw new RuntimeException(
            'Stripe price validation failed: ' . $billing
        );
    }

    $prices[$billing] = $price->id;
}

$plan->update([
    'stripe_monthly_price_id' => $prices['monthly'],
    'stripe_annual_price_id' => $prices['annual'],
]);

echo PHP_EOL;
echo "IVISION Starter synchronised successfully." . PHP_EOL;
echo "Product: " . $product->id . PHP_EOL;
echo "Monthly: " . $prices['monthly'] . PHP_EOL;
echo "Annual: " . $prices['annual'] . PHP_EOL;
