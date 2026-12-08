<?php

declare(strict_types=1);

namespace Tests\Support\Stripe;

use LogicException;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\StreamingClientInterface;

final class BlockedStripeHttpClient implements ClientInterface, StreamingClientInterface
{
    public function request(
        $method,
        $absUrl,
        $headers,
        $params,
        $hasFile,
        $apiMode = 'v1',
        $maxNetworkRetries = null
    ): array {
        throw new LogicException(
            'Unexpected Stripe network request blocked during testing.'
        );
    }

    public function requestStream(
        $method,
        $absUrl,
        $headers,
        $params,
        $hasFile,
        $readBodyChunkCallable,
        $apiMode = 'v1',
        $maxNetworkRetries = null
    ): array {
        throw new LogicException(
            'Unexpected Stripe streaming request blocked during testing.'
        );
    }
}
