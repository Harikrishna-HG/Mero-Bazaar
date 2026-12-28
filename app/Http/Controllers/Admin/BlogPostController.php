<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\StoresImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BlogPostRequest;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogPostController extends Controller
{
    use StoresImages;

    public function index(Request $request): View
    {
        return view('admin.blog-posts.index', [
            'posts' => BlogPost::with(['category', 'author'])
                ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new BlogPost(['status' => 'draft']));
    }

    public function store(BlogPostRequest $request): RedirectResponse
    {
        $blogPost = BlogPost::create([
            ...$request->payload(),
            'featured_image' => $this->storeImage($request, 'featured_image', 'blog'),
            'author_id' => $request->user()->id,
        ]);
        log_activity('blog_post.created', $blogPost, 'Blog post created');

        return redirect()->route('admin.blog-posts.index')->with('success', 'Blog post created.');
    }

    public function edit(BlogPost $blogPost): View
    {
        return $this->form($blogPost);
    }

    public function update(BlogPostRequest $request, BlogPost $blogPost): RedirectResponse
    {
        $blogPost->update([
            ...$request->payload(),
            'featured_image' => $this->storeImage($request, 'featured_image', 'blog', $blogPost->featured_image),
        ]);
        log_activity('blog_post.updated', $blogPost, 'Blog post updated');

        return redirect()->route('admin.blog-posts.index')->with('success', 'Blog post updated.');
    }

    public function destroy(BlogPost $blogPost): RedirectResponse
    {
        $blogPost->delete();
        log_activity('blog_post.deleted', null, 'Blog post deleted (#'.$blogPost->id.')');

        return redirect()->route('admin.blog-posts.index')->with('success', 'Blog post deleted.');
    }

    private function form(BlogPost $blogPost): View
    {
        return view('admin.blog-posts.form', [
            'blogPost' => $blogPost,
            'categories' => BlogCategory::orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
