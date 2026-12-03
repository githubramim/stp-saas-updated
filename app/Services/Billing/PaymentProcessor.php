<?php

namespace App\Services\Billing;

use App\Models\GatewayEvent;
use App\Models\PlatformInvoice;
use App\Services\Billing\Gateways\GatewayResult;
use App\Services\Billing\Gateways\PaymentGateway;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Shared callback pipeline for the IPN webhook and the browser success URL.
 * A gateway event is recorded exactly once; the invoice is only marked paid
 * when the server-to-server validation matches the invoice amount/currency.
 */
class PaymentProcessor
{
    public function __construct(private readonly InvoiceService $invoices) {}

    /**
     * @return array{status: string, invoice: ?PlatformInvoice, paid: bool, message: ?string}
     */
    public function process(PaymentGateway $gateway, Request $request): array
    {
        $tranId = (string) ($request->input('tran_id') ?: $request->input('value_a'));
        $invoice = $tranId === ''
            ? null
            : PlatformInvoice::withoutGlobalScope('institute')->where('number', $tranId)->first();

        if (! $invoice) {
            return ['status' => 'ignored', 'invoice' => null, 'paid' => false, 'message' => 'Unknown invoice.'];
        }

        $result = $gateway->verify($request);

        $event = $this->recordEvent($gateway->name(), $result);

        $paid = false;

        if (! $event->processed_at) {
            $paid = DB::transaction(function () use ($event, $invoice, $result, $gateway) {
                $locked = GatewayEvent::lockForUpdate()->find($event->id);

                if (! $locked || $locked->processed_at) {
                    return false;
                }

                $paidNow = false;

                if ($result->isPaid() && $this->amountMatches($invoice, $result)) {
                    $paidNow = $this->invoices->markPaid($invoice, [
                        'gateway' => $gateway->name(),
                        'reference' => $result->reference,
                    ]);
                }

                $locked->forceFill([
                    'status' => $result->status,
                    'reference' => $result->reference,
                    'payload' => $result->payload,
                    'processed_at' => now(),
                ])->save();

                return $paidNow;
            });
        }

        if ($paid) {
            $invoice->refresh();
        }

        return [
            'status' => $result->status,
            'invoice' => $invoice,
            'paid' => $paid,
            'message' => $result->message,
        ];
    }

    /**
     * Amount/currency guard. The validation API's amount is authoritative, so a
     * tampered callback cannot pay a higher-value plan for less money.
     */
    public function amountMatches(PlatformInvoice $invoice, GatewayResult $result): bool
    {
        if ($result->amount === null) {
            return false;
        }

        if (abs($result->amount - (float) $invoice->total) > 0.01) {
            return false;
        }

        if ($result->currency !== null && strcasecmp($result->currency, (string) $invoice->currency) !== 0) {
            return false;
        }

        return true;
    }

    private function recordEvent(string $gateway, GatewayResult $result): GatewayEvent
    {
        try {
            return GatewayEvent::firstOrCreate(
                ['gateway' => $gateway, 'event_id' => $result->eventId],
                [
                    'event_type' => 'callback',
                    'status' => $result->status,
                    'reference' => $result->reference,
                    'payload' => $result->payload,
                ]
            );
        } catch (QueryException $e) {
            // A concurrent callback won the unique-key race. Use its row.
            $existing = GatewayEvent::where('gateway', $gateway)
                ->where('event_id', $result->eventId)
                ->first();

            if ($existing) {
                return $existing;
            }

            throw $e;
        }
    }
}
