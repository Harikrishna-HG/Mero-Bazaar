<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingMethod extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'code',
        'slug',
        'description',
        'base_rate',
        'estimated_days_min',
        'estimated_days_max',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'base_rate' => 'integer',
            'estimated_days_min' => 'integer',
            'estimated_days_max' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function zones(): HasMany
    {
        return $this->hasMany(ShippingZone::class);
    }

    public function activeZones(): HasMany
    {
        return $this->hasMany(ShippingZone::class)->where('is_active', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function estimateLabel(): string
    {
        if ((int) $this->estimated_days_min === (int) $this->estimated_days_max) {
            return $this->estimated_days_min.' business day(s)';
        }

        return $this->estimated_days_min.'-'.$this->estimated_days_max.' business days';
    }
}
