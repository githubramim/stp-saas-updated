<?php

namespace App\Services\Billing\Gateways;

use App\Models\PlatformInvoice;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function name(): string;

    public function label(): string;

    /**
     * Begin a hosted checkout. Returns at least a "redirect_url" key.
     *
     * @return array{redirect_url: string, payload?: array, manual?: bool}
     */
    public function createCheckout(PlatformInvoice $invoice, array $context = []): array;

    /**
     * Verify an IPN/browser callback server-to-server and normalise the
     * outcome. Implementations must not trust request fields directly.
     */
    public function verify(Request $request): GatewayResult;
}
