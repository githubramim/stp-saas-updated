<?php

namespace App\Services\Billing\Gateways;

use App\Models\PlatformInvoice;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * SSLCommerz hosted checkout.
 *
 * Checkout creates a payment session and redirects to GatewayPageURL. The
 * callback is never trusted on its own: every IPN/success request is verified
 * with SSLCommerz's validation-server API using our store credentials, which
 * also gives us the authoritative amount, currency and transaction status.
 */
class SslCommerzGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'sslcommerz';
    }

    public function label(): string
    {
        return (string) config('billing.gateways.sslcommerz.label', 'SSLCommerz');
    }

    public function createCheckout(PlatformInvoice $invoice, array $context = []): array
    {
        $this->assertConfigured();

        $institute = $invoice->institute;
        $plan = $invoice->plan;

        $payload = [
            'store_id' => $this->config('store_id'),
            'store_passwd' => $this->config('store_password'),
            'total_amount' => number_format((float) $invoice->total, 2, '.', ''),
            'currency' => $invoice->currency ?: config('billing.currency', 'BDT'),
            'tran_id' => $invoice->number,
            'success_url' => route('billing.payment.success'),
            'fail_url' => route('billing.payment.fail'),
            'cancel_url' => route('billing.payment.cancel'),
            'ipn_url' => route('webhooks.sslcommerz'),
            'cus_name' => $institute?->name ?? 'STP tenant',
            'cus_email' => $institute?->email ?? 'billing@example.com',
            'cus_add1' => $institute?->address ?: 'Dhaka',
            'cus_city' => 'Dhaka',
            'cus_postcode' => '1000',
            'cus_country' => 'Bangladesh',
            'cus_phone' => $institute?->mobile ?: '01700000000',
            'shipping_method' => 'NO',
            'num_of_item' => 1,
            'product_name' => $plan?->name ?? 'Subscription',
            'product_category' => 'Software subscription',
            'product_profile' => 'general',
            'value_a' => $invoice->number,
            'value_b' => (string) $invoice->institute_id,
        ];

        try {
            $response = Http::asForm()
                ->timeout($this->timeout())
                ->post($this->baseUrl().'/gwprocess/v4/api.php', $payload);
        } catch (ConnectionException $e) {
            Log::error('SSLCommerz checkout connection failed', ['error' => $e->getMessage()]);

            throw new RuntimeException('The payment gateway is unreachable. Please try again.');
        }

        $data = $response->json();

        if (! is_array($data) || strtoupper((string) ($data['status'] ?? '')) !== 'SUCCESS') {
            Log::error('SSLCommerz checkout rejected', [
                'invoice' => $invoice->number,
                'response' => $data ?? $response->body(),
            ]);

            throw new RuntimeException($data['failedreason'] ?? 'The payment gateway rejected this checkout.');
        }

        $redirect = $data['GatewayPageURL'] ?? $data['redirectGatewayURL'] ?? null;

        if (! is_string($redirect) || $redirect === '') {
            throw new RuntimeException('The payment gateway did not return a checkout URL.');
        }

        return [
            'redirect_url' => $redirect,
            'payload' => $data,
        ];
    }

    public function verify(Request $request): GatewayResult
    {
        $tranId = (string) ($request->input('tran_id') ?: $request->input('value_a'));
        $valId = trim((string) $request->input('val_id'));
        $rawStatus = strtoupper((string) $request->input('status'));

        if (in_array($rawStatus, ['FAILED', 'CANCELLED', 'CANCELED'], true)) {
            return new GatewayResult(
                eventId: 'fail:'.$tranId.':'.$rawStatus.':'.(string) $request->input('bank_tran_id'),
                status: 'failed',
                payload: $request->all(),
                reference: $request->input('bank_tran_id'),
                message: $request->input('error') ?: 'Payment failed or was cancelled.',
            );
        }

        if ($valId === '') {
            return new GatewayResult(
                eventId: 'tran:'.$tranId.':'.($rawStatus ?: 'callback'),
                status: 'pending',
                payload: $request->all(),
                message: 'Waiting for gateway validation.',
            );
        }

        $this->assertConfigured();

        try {
            $response = Http::timeout($this->timeout())
                ->get($this->baseUrl().'/validator/api/validationserverAPI.php', [
                    'val_id' => $valId,
                    'store_id' => $this->config('store_id'),
                    'store_passwd' => $this->config('store_password'),
                    'format' => 'json',
                ]);
        } catch (ConnectionException $e) {
            Log::error('SSLCommerz validation connection failed', [
                'tran_id' => $tranId,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException('Unable to verify the payment with SSLCommerz.');
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('SSLCommerz returned an invalid validation response.');
        }

        $valid = in_array(strtoupper((string) ($data['status'] ?? '')), ['VALID', 'VALIDATED'], true);

        if (! $valid) {
            return new GatewayResult(
                eventId: $valId,
                status: 'failed',
                payload: $data,
                reference: $data['bank_tran_id'] ?? null,
                message: $data['error'] ?? 'SSLCommerz could not validate this payment.',
            );
        }

        $validatedTranId = (string) ($data['tran_id'] ?? '');
        if ($validatedTranId !== '' && $tranId !== '' && ! hash_equals($validatedTranId, $tranId)) {
            return new GatewayResult(
                eventId: $valId,
                status: 'failed',
                payload: $data,
                reference: $data['bank_tran_id'] ?? null,
                message: 'Transaction reference mismatch.',
            );
        }

        $amount = isset($data['amount']) ? (float) $data['amount'] : null;

        return new GatewayResult(
            eventId: $valId,
            status: 'paid',
            payload: $data,
            reference: $data['bank_tran_id'] ?? $valId,
            amount: $amount,
            currency: isset($data['currency']) ? (string) $data['currency'] : null,
        );
    }

    private function assertConfigured(): void
    {
        if (! $this->config('store_id') || ! $this->config('store_password')) {
            throw new RuntimeException(
                'SSLCommerz is not configured. Set SSLCOMMERZ_STORE_ID and SSLCOMMERZ_STORE_PASSWORD, or use manual billing.'
            );
        }
    }

    private function config(string $key): mixed
    {
        return config('billing.gateways.sslcommerz.'.$key);
    }

    private function timeout(): int
    {
        return max(5, (int) $this->config('timeout') ?: 20);
    }

    private function baseUrl(): string
    {
        $sandbox = (bool) $this->config('sandbox');

        return rtrim((string) ($sandbox
            ? $this->config('sandbox_url')
            : $this->config('live_url')), '/');
    }
}
