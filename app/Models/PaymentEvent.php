<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentEvent extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'payment_transaction_id',
        'order_id',
        'payment_gateway_id',
        'event_type',
        'status',
        'signature_valid',
        'amount_expected',
        'amount_received',
        'payload',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'signature_valid' => 'boolean',
            'amount_expected' => 'integer',
            'amount_received' => 'integer',
            'payload' => 'array',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }

    public function paymentTransaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'payment_gateway_id');
    }
}
