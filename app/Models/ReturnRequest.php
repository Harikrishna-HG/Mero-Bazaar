<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnRequest extends Model
{
    use HasFactory;

    protected $table = 'returns';

    public const STATUSES = ['requested', 'approved', 'rejected', 'received', 'refunded', 'cancelled'];

    public const ACTIVE_STATUSES = ['requested', 'approved', 'received'];

    /** @var array<int, string> */
    protected $fillable = [
        'return_number',
        'order_id',
        'user_id',
        'status',
        'reason',
        'description',
        'resolution',
        'refund_amount',
        'items',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'refund_amount' => 'integer',
            'items' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    public function statusLabel(): string
    {
        return ucfirst((string) $this->status);
    }
}
