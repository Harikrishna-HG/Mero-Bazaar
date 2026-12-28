<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingZone extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'shipping_method_id',
        'name',
        'province',
        'district',
        'rate',
        'free_shipping_threshold',
        'estimated_days_min',
        'estimated_days_max',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'integer',
            'free_shipping_threshold' => 'integer',
            'estimated_days_min' => 'integer',
            'estimated_days_max' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class, 'shipping_method_id');
    }

    public function shippingMethod(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class, 'shipping_method_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getLabelAttribute(): string
    {
        return $this->labelText();
    }

    public function labelText(): string
    {
        if ($this->district !== null && $this->district !== '') {
            return $this->district.($this->province ? ', '.$this->province : '');
        }

        if ($this->province !== null && $this->province !== '') {
            return $this->province.' Province';
        }

        return 'All Nepal';
    }
}
