<?php

namespace App\Models;

use App\Enums\CouponType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'value',
        'min_order_amount',
        'max_discount_amount',
        'usage_limit',
        'per_user_limit',
        'used_count',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'min_order_amount' => 'integer',
            'max_discount_amount' => 'integer',
            'usage_limit' => 'integer',
            'per_user_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Coupon $coupon): void {
            $coupon->code = strtoupper(trim((string) $coupon->code));
        });
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isPercentage(): bool
    {
        return $this->type === CouponType::Percentage->value;
    }

    public function typeLabel(): string
    {
        return CouponType::tryFrom((string) $this->type)?->label() ?? (string) $this->type;
    }

    public function discountFor(int $subtotalPaisa): int
    {
        if ($subtotalPaisa <= 0 || $subtotalPaisa < (int) $this->min_order_amount) {
            return 0;
        }

        if ($this->isPercentage()) {
            $discount = intdiv($subtotalPaisa * (int) $this->value, 100);
            if ($this->max_discount_amount !== null && (int) $this->max_discount_amount > 0) {
                $discount = min($discount, (int) $this->max_discount_amount);
            }
        } else {
            $discount = (int) $this->value;
        }

        return max(0, min($discount, $subtotalPaisa));
    }

    public function isWithinSchedule(): bool
    {
        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->expires_at && $now->gt($this->expires_at)) {
            return false;
        }

        return true;
    }

    public function hasRemainingUsage(): bool
    {
        return $this->usage_limit === null || (int) $this->used_count < (int) $this->usage_limit;
    }
}
