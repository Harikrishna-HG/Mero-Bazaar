<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'processing', 'completed', 'failed', 'rejected'];

    /** @var array<int, string> */
    protected $fillable = [
        'refund_number',
        'request_token',
        'order_id',
        'payment_transaction_id',
        'processed_by',
        'amount',
        'reason',
        'method',
        'is_partial',
        'status',
        'gateway_reference',
        'mobile',
        'gateway_response',
        'processed_at',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'is_partial' => 'boolean',
            'gateway_response' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function paymentTransaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'completed' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
            'failed', 'rejected' => 'bg-rose-100 text-rose-800 ring-rose-200',
            default => 'bg-amber-100 text-amber-800 ring-amber-200',
        };
    }
}
