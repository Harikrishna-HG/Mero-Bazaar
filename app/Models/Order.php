<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address',
        'billing_address',
        'shipping_method_id',
        'shipping_method_name',
        'shipping_zone_id',
        'subtotal',
        'discount_amount',
        'coupon_id',
        'coupon_code',
        'shipping_amount',
        'tax_amount',
        'total_amount',
        'currency',
        'status',
        'payment_status',
        'payment_method',
        'payment_gateway_id',
        'paid_at',
        'idempotency_key',
        'stock_reserved',
        'reserved_until',
        'cancellation_reason',
        'cancelled_at',
        'delivered_at',
        'notes',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'shipping_address' => 'array',
            'billing_address' => 'array',
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'shipping_amount' => 'integer',
            'tax_amount' => 'integer',
            'total_amount' => 'integer',
            'stock_reserved' => 'boolean',
            'paid_at' => 'datetime',
            'reserved_until' => 'datetime',
            'cancelled_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function shippingMethod(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class);
    }

    public function shippingZone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class);
    }

    public function paymentGateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function statusEnum(): OrderStatus
    {
        return OrderStatus::from((string) $this->status);
    }

    public function paymentStatusEnum(): PaymentStatus
    {
        return PaymentStatus::tryFrom((string) $this->payment_status) ?? PaymentStatus::Pending;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    public function statusBadgeClass(): string
    {
        return $this->statusEnum()->badgeClass();
    }

    public function paymentStatusLabel(): string
    {
        return $this->paymentStatusEnum()->label();
    }

    public function paymentStatusBadgeClass(): string
    {
        return $this->paymentStatusEnum()->badgeClass();
    }

    public function addressSummary(): string
    {
        $a = $this->shipping_address ?? [];
        if (! is_array($a)) {
            return '';
        }

        $parts = array_filter([
            $a['street'] ?? null,
            isset($a['ward_number']) ? 'Ward '.$a['ward_number'] : null,
            $a['municipality'] ?? null,
            $a['district'] ?? null,
            $a['province'] ?? null,
        ], fn ($v) => filled($v));

        return implode(', ', $parts);
    }

    public function province(): ?string
    {
        $a = $this->shipping_address;

        return is_array($a) ? ($a['province'] ?? null) : null;
    }

    public function district(): ?string
    {
        $a = $this->shipping_address;

        return is_array($a) ? ($a['district'] ?? null) : null;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid->value || $this->payment_status === PaymentStatus::PartiallyRefunded->value;
    }

    public function canRetryPayment(): bool
    {
        return ! $this->isPaid()
            && in_array($this->status, [OrderStatus::Pending->value, OrderStatus::Confirmed->value], true)
            && in_array($this->payment_method, ['esewa', 'khalti'], true);
    }
}
