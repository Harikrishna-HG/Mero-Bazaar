<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentTransaction extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'order_id',
        'payment_gateway_id',
        'user_id',
        'amount',
        'currency',
        'status',
        'transaction_uuid',
        'pidx',
        'gateway_transaction_id',
        'payment_url',
        'request_payload',
        'response_payload',
        'verified_at',
        'paid_at',
        'failed_at',
        'failure_reason',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'payment_gateway_id');
    }

    public function paymentGateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'payment_gateway_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class)->latest('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('status', $status) : $query;
    }

    public function isPaid(): bool
    {
        return $this->status === TransactionStatus::Paid->value;
    }

    public function isFinalized(): bool
    {
        return in_array($this->status, [
            TransactionStatus::Paid->value,
            TransactionStatus::Refunded->value,
        ], true);
    }

    public function statusLabel(): string
    {
        return TransactionStatus::tryFrom((string) $this->status)?->label() ?? (string) $this->status;
    }

    public function statusBadgeClass(): string
    {
        return TransactionStatus::tryFrom((string) $this->status)?->badgeClass() ?? 'bg-slate-100 text-slate-800';
    }
}
