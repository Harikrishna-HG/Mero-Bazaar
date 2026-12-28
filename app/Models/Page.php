<?php

namespace App\Models;

use App\Support\SafeHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'title',
        'slug',
        'content',
        'excerpt',
        'template',
        'is_published',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function cleanContent(): string
    {
        return SafeHtml::clean((string) $this->content);
    }

    public function url(): string
    {
        return route('pages.show', $this->slug);
    }

    public function metaTitle(): string
    {
        return $this->meta_title ?: $this->title.' | Mero Bazaar';
    }
}
