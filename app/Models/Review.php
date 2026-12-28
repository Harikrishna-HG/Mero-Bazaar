<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'user_id',
        'product_id',
        'order_item_id',
        'rating',
        'title',
        'comment',
        'is_verified_purchase',
        'is_approved',
        'approved_at',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_verified_purchase' => 'boolean',
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('is_approved', true);
    }

    public static function recalculateProductRating(int $productId): void
    {
        $stats = static::where('product_id', $productId)
            ->where('is_approved', true)
            ->selectRaw('COUNT(*) as aggregate_count, AVG(rating) as average_rating')
            ->first();

        $count = (int) ($stats->aggregate_count ?? 0);
        // Convert average to integer hundredths without floats, then back to decimal string.
        $avg = $stats?->average_rating !== null ? (string) $stats->average_rating : '0';
        $parts = explode('.', $avg);
        $whole = (int) ($parts[0] ?? 0);
        $fraction = str_pad($parts[1] ?? '0', 4, '0');
        $hundredths = ($whole * 100) + intdiv(((int) substr($fraction, 0, 4)) + 50, 100);

        Product::whereKey($productId)->update([
            'rating_count' => $count,
            'rating_avg' => sprintf('%d.%02d', intdiv($hundredths, 100), $hundredths % 100),
        ]);
    }
}
