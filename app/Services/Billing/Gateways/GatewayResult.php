<?php

namespace App\Services\Billing\Gateways;

/**
 * Normalised result of verifying a gateway callback.
 */
class GatewayResult
{
    public function __construct(
        public readonly string $eventId,
        public readonly string $status, // paid, pending, failed
        public readonly array $payload = [],
        public readonly ?string $reference = null,
        public readonly ?float $amount = null,
        public readonly ?string $currency = null,
        public readonly ?string $message = null,
    ) {}

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }
}
