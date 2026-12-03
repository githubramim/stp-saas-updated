<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Idempotency ledger for payment-gateway callbacks. A gateway event id (for
 * SSLCommerz, the validation id) may only ever be processed once.
 */
class GatewayEvent extends Model
{
    protected $fillable = [
        'gateway', 'event_id', 'event_type', 'status', 'reference',
        'payload', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function isProcessed(): bool
    {
        return $this->processed_at !== null;
    }
}
