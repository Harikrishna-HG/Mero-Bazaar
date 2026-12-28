<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'cart_id',
        'product_id',
        'product_variant_id',
        'quantity',
        'unit_price',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'integer',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function unitPrice(): int
    {
        if ($this->variant && $this->variant->is_active) {
            return (int) $this->variant->price;
        }

        return $this->product ? (int) $this->product->base_price : (int) $this->unit_price;
    }

    public function lineTotal(): int
    {
        return $this->unitPrice() * (int) $this->quantity;
    }

    public function availableStock(): int
    {
        if ($this->variant) {
            return $this->variant->is_active ? (int) $this->variant->stock_quantity : 0;
        }

        return $this->product && $this->product->is_active ? (int) $this->product->stock_quantity : 0;
    }
}
