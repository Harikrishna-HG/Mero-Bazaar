<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function (): string {
            $urls = collect(['home', 'shop.index', 'categories.index', 'brands.index', 'blog.index', 'faq', 'contact'])
                ->map(fn (string $name): array => ['loc' => route($name), 'lastmod' => null]);

            foreach ([
                Product::published()->select(['id', 'slug', 'category_id', 'updated_at']),
                Category::active(),
                Brand::active(),
                BlogPost::published(),
                Page::published(),
            ] as $query) {
                foreach ($query->get() as $model) {
                    $urls->push(['loc' => $model->url(), 'lastmod' => $model->updated_at?->toAtomString()]);
                }
            }

            return '<?xml version="1.0" encoding="UTF-8"?>'."\n".view('content.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
