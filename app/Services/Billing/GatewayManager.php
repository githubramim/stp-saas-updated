<?php

namespace App\Services\Billing;

use App\Services\Billing\Gateways\ManualGateway;
use App\Services\Billing\Gateways\PaymentGateway;
use App\Services\Billing\Gateways\SslCommerzGateway;
use InvalidArgumentException;

class GatewayManager
{
    public function gateway(?string $name = null): PaymentGateway
    {
        $name = $name ?: (string) config('billing.default_gateway', 'sslcommerz');

        return match ($name) {
            'sslcommerz' => app(SslCommerzGateway::class),
            'manual' => app(ManualGateway::class),
            default => throw new InvalidArgumentException("Unsupported payment gateway [{$name}]."),
        };
    }

    /**
     * @return array<string, string> key => label
     */
    public function options(): array
    {
        return [
            'sslcommerz' => (string) config('billing.gateways.sslcommerz.label', 'SSLCommerz'),
            'manual' => (string) config('billing.gateways.manual.label', 'Bank transfer / manual'),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function names(): array
    {
        return array_keys($this->options());
    }
}
