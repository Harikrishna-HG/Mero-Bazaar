<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $category = (string) $request->string('category');

        return view('blog.index', [
            'posts' => BlogPost::published()
                ->with(['category', 'author:id,name'])
                ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")))
                ->when($category !== '', fn (Builder $q) => $q->whereHas('category', fn (Builder $c) => $c->where('slug', $category)))
                ->latest('published_at')->paginate(9)->withQueryString(),
            'categories' => BlogCategory::active()->orderBy('name')->get(),
        ]);
    }

    public function show(string $slug): View
    {
        $post = BlogPost::published()->with(['category', 'author:id,name'])->where('slug', $slug)->firstOrFail();
        BlogPost::withoutTimestamps(fn () => $post->increment('views_count'));

        return view('blog.show', [
            'post' => $post,
            'related' => BlogPost::published()->whereKeyNot($post->id)->where('blog_category_id', $post->blog_category_id)->latest('published_at')->limit(3)->get(),
        ]);
    }
}
