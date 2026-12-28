<?php

namespace App\Models;

use App\Support\SafeHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'sku',
        'short_description',
        'description',
        'base_price',
        'compare_price',
        'has_variants',
        'stock_quantity',
        'low_stock_threshold',
        'weight_grams',
        'dimensions',
        'specifications',
        'attributes',
        'status',
        'is_active',
        'is_featured',
        'is_new',
        'is_best_seller',
        'sold_count',
        'rating_avg',
        'rating_count',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'integer',
            'compare_price' => 'integer',
            'has_variants' => 'boolean',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'weight_grams' => 'integer',
            'dimensions' => 'array',
            'specifications' => 'array',
            'attributes' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_new' => 'boolean',
            'is_best_seller' => 'boolean',
            'sold_count' => 'integer',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function activeVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->where('is_active', true)->orderBy('price')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('is_approved', true)->latest();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->where('is_active', true)->whereHas('category', fn (Builder $q) => $q->where('is_active', true));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Products, or any of their active variants, at or below their own threshold.
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('status', '!=', 'archived')->where(fn (Builder $inner) => $inner
            ->where(fn (Builder $simple) => $simple->where('has_variants', false)->whereColumn('stock_quantity', '<=', 'low_stock_threshold'))
            ->orWhereHas('variants', fn (Builder $variant) => $variant->where('is_active', true)->whereColumn('stock_quantity', '<=', 'low_stock_threshold')));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $like = '%'.$term.'%';
            $q->where('name', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhere('short_description', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhereHas('brand', fn (Builder $bq) => $bq->where('name', 'like', $like));
        });
    }

    public function price(): int
    {
        if ($this->has_variants) {
            $variantPrices = $this->relationLoaded('activeVariants')
                ? $this->activeVariants->pluck('price')
                : $this->activeVariants()->pluck('price');

            if ($variantPrices->isNotEmpty()) {
                return (int) $variantPrices->min();
            }
        }

        return (int) $this->base_price;
    }

    public function comparePrice(): ?int
    {
        if ($this->has_variants && $this->relationLoaded('activeVariants')) {
            $matched = $this->activeVariants->firstWhere('price', $this->price());
            if ($matched?->compare_price) {
                return (int) $matched->compare_price;
            }
        }

        return $this->compare_price !== null ? (int) $this->compare_price : null;
    }

    public function discountPercent(): int
    {
        $compare = $this->comparePrice();
        $price = $this->price();
        if ($compare === null || $compare <= $price || $compare <= 0) {
            return 0;
        }

        return intdiv(($compare - $price) * 100, $compare);
    }

    public function isInStock(): bool
    {
        return (bool) $this->is_active && $this->status === 'published' && (int) $this->stock_quantity > 0;
    }

    public function isLowStock(): bool
    {
        return (int) $this->stock_quantity > 0 && (int) $this->stock_quantity <= (int) $this->low_stock_threshold;
    }

    public function url(): string
    {
        return route('products.show', $this->slug);
    }

    public function imageUrl(): string
    {
        $image = $this->relationLoaded('images')
            ? $this->images->first()
            : $this->images()->first();

        return $image ? $image->url() : asset('images/placeholder.svg');
    }

    public function metaTitle(): string
    {
        return $this->meta_title ?: $this->name.' | Mero Bazaar';
    }

    public function metaDescription(): string
    {
        return $this->meta_description ?: (Str::limit(strip_tags((string) ($this->short_description ?: $this->description)), 155) ?: $this->name);
    }

    public function cleanDescription(): string
    {
        return SafeHtml::clean((string) $this->description);
    }

    /**
     * Keep the parent's price and stock equal to its cheapest active variant and total variant
     * stock, so listing filters and sorting work on one indexed column.
     */
    public function syncFromVariants(): void
    {
        $variants = $this->activeVariants()->get();
        $this->has_variants = $this->variants()->exists();
        // Without an active variant nothing can be sold, so the product counts as out of stock.
        $this->stock_quantity = (int) $variants->sum('stock_quantity');
        if ($cheapest = $variants->first()) {
            $this->base_price = $cheapest->price;
            $this->compare_price = $cheapest->compare_price;
        }
        $this->save();
    }

    public function syncAggregateStock(): void
    {
        if ($this->has_variants) {
            $sum = (int) $this->variants()->where('is_active', true)->sum('stock_quantity');
            $this->forceFill(['stock_quantity' => $sum])->save();
        }
    }
}
