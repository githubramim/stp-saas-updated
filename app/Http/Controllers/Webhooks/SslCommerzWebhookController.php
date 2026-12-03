<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\Billing\GatewayManager;
use App\Services\Billing\PaymentProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Server-to-server IPN endpoint for SSLCommerz.
 *
 * The payload is never trusted on its own: PaymentProcessor re-validates the
 * transaction with SSLCommerz and records a single idempotent gateway event
 * before an invoice can be marked paid.
 */
class SslCommerzWebhookController extends Controller
{
    public function __invoke(Request $request, GatewayManager $gateways, PaymentProcessor $processor): Response
    {
        try {
            $result = $processor->process($gateways->gateway('sslcommerz'), $request);
        } catch (Throwable $e) {
            // Return 500 so the gateway retries; nothing has been marked paid
            // and the event is safe to replay.
            Log::error('SSLCommerz IPN failed', [
                'tran_id' => $request->input('tran_id'),
                'error' => $e->getMessage(),
            ]);

            return response('IPN processing failed', 500);
        }

        Log::info('SSLCommerz IPN handled', [
            'tran_id' => $request->input('tran_id'),
            'status' => $result['status'],
            'paid' => $result['paid'],
        ]);

        // Always acknowledge accepted callbacks so the gateway stops retrying.
        return response('OK', 200);
    }
}
