<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'title',
        'subtitle',
        'description',
        'badge_text',
        'image',
        'mobile_image',
        'cta_text',
        'cta_url',
        'secondary_cta_text',
        'secondary_cta_url',
        'placement',
        'sort_order',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public function scopePlacement(Builder $query, string $placement): Builder
    {
        return $query->where('placement', $placement);
    }

    public function imageUrl(): string
    {
        return $this->image ? asset('storage/'.ltrim($this->image, '/')) : asset('images/placeholder.svg');
    }

    public function mobileImageUrl(): string
    {
        return $this->mobile_image ? asset('storage/'.ltrim($this->mobile_image, '/')) : $this->imageUrl();
    }

    public function safeCtaUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return str_starts_with($url, '/') || str_starts_with($url, 'http://') || str_starts_with($url, 'https://') ? $url : null;
    }
}
