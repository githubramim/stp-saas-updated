<?php

namespace App\Services\Billing\Gateways;

use App\Models\PlatformInvoice;
use Illuminate\Http\Request;

/**
 * Offline settlement (bank transfer / enterprise contract). A platform
 * operator marks the invoice paid once the funds arrive.
 */
class ManualGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'manual';
    }

    public function label(): string
    {
        return (string) config('billing.gateways.manual.label', 'Bank transfer / manual');
    }

    public function createCheckout(PlatformInvoice $invoice, array $context = []): array
    {
        return [
            'redirect_url' => route('billing.invoice', $invoice),
            'manual' => true,
        ];
    }

    public function verify(Request $request): GatewayResult
    {
        return new GatewayResult(
            eventId: 'manual:'.(string) $request->input('tran_id'),
            status: 'pending',
            payload: $request->all(),
            message: 'Manual payments are confirmed by the platform team.',
        );
    }
}
