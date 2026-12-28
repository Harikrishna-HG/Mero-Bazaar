<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'product_id',
        'name',
        'sku',
        'price',
        'compare_price',
        'stock_quantity',
        'low_stock_threshold',
        'attributes',
        'image',
        'weight_grams',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'compare_price' => 'integer',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'attributes' => 'array',
            'weight_grams' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isInStock(): bool
    {
        return (bool) $this->is_active && (int) $this->stock_quantity > 0;
    }

    public function attributesLabel(): string
    {
        $attrs = $this->attributes;
        if (is_array($attrs) && $attrs !== []) {
            return collect($attrs)->map(fn ($v, $k) => ucfirst((string) $k).': '.(is_scalar($v) ? (string) $v : json_encode($v)))->implode(' / ');
        }

        return $this->name;
    }

    public function imageUrl(): string
    {
        if ($this->image) {
            return asset('storage/'.ltrim($this->image, '/'));
        }

        return $this->product ? $this->product->imageUrl() : asset('images/placeholder.svg');
    }
}
