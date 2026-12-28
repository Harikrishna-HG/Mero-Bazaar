<?php

namespace App\Models;

use App\Support\SafeHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'blog_category_id',
        'author_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'tags',
        'status',
        'is_featured',
        'published_at',
        'views_count',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function blogCategory(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function cleanContent(): string
    {
        return SafeHtml::clean((string) $this->content);
    }

    public function url(): string
    {
        return route('blog.show', $this->slug);
    }

    public function imageUrl(): string
    {
        return $this->featured_image ? asset('storage/'.ltrim($this->featured_image, '/')) : asset('images/placeholder.svg');
    }

    public function metaTitle(): string
    {
        return $this->meta_title ?: $this->title.' | Mero Bazaar Blog';
    }

    public function metaDescription(): string
    {
        return $this->meta_description ?: (Str::limit(strip_tags((string) ($this->excerpt ?: $this->content)), 155));
    }
}
