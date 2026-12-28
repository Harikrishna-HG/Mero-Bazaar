<?php

namespace App\Services;

use App\Models\Product;
use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ProductCatalogService
{
    /** Relations every product card needs; loading them here prevents N+1 queries. */
    public const CARD_RELATIONS = ['images', 'category', 'activeVariants'];

    /** @var array<string, string> */
    public const SORTS = [
        'newest' => 'Newest first',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'popular' => 'Most popular',
        'rating' => 'Best rated',
    ];

    /**
     * Unknown or malformed filter values are ignored rather than rejected, so shared links never break.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::published()
            ->with(self::CARD_RELATIONS)
            ->search($this->text($filters, 'q'))
            ->when($this->text($filters, 'category'), fn (Builder $q, string $slug) => $q->whereHas(
                'category',
                fn (Builder $c) => $c->where('slug', $slug)->orWhereHas('parent', fn (Builder $p) => $p->where('slug', $slug)),
            ))
            ->when($this->text($filters, 'brand'), fn (Builder $q, string $slug) => $q->whereHas('brand', fn (Builder $b) => $b->where('slug', $slug)));

        $min = Money::fromRupees($this->text($filters, 'min_price') ?? '');
        $max = Money::fromRupees($this->text($filters, 'max_price') ?? '');
        $rating = (int) ($this->text($filters, 'rating') ?? 0);

        $query
            ->when($min !== null, fn (Builder $q) => $q->where('base_price', '>=', $min))
            ->when($max !== null, fn (Builder $q) => $q->where('base_price', '<=', $max))
            ->when($rating >= 1 && $rating <= 5, fn (Builder $q) => $q->where('rating_avg', '>=', $rating))
            ->when($this->text($filters, 'availability') === 'in_stock', fn (Builder $q) => $q->where('stock_quantity', '>', 0))
            ->when($this->text($filters, 'offer') === '1', fn (Builder $q) => $q->whereColumn('compare_price', '>', 'base_price'));

        match ($this->text($filters, 'sort')) {
            'price_asc' => $query->orderBy('base_price'),
            'price_desc' => $query->orderByDesc('base_price'),
            'popular' => $query->orderByDesc('sold_count'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count'),
            default => $query->latest(),
        };

        return $query->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    /** @param  array<string, mixed>  $filters */
    private function text(array $filters, string $key): ?string
    {
        $value = $filters[$key] ?? null;

        return is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, 120) : null;
    }
}
