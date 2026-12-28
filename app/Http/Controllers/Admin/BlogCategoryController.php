<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BlogCategoryRequest;
use App\Models\BlogCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogCategoryController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.blog-categories.index', [
            'categories' => BlogCategory::withCount('posts')
                ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
                ->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new BlogCategory(['is_active' => true]));
    }

    public function store(BlogCategoryRequest $request): RedirectResponse
    {
        $blogCategory = BlogCategory::create($request->payload());
        log_activity('blog_category.created', $blogCategory, 'Blog category created');

        return redirect()->route('admin.blog-categories.index')->with('success', 'Blog category created.');
    }

    public function edit(BlogCategory $blogCategory): View
    {
        return $this->form($blogCategory);
    }

    public function update(BlogCategoryRequest $request, BlogCategory $blogCategory): RedirectResponse
    {
        $blogCategory->update($request->payload());
        log_activity('blog_category.updated', $blogCategory, 'Blog category updated');

        return redirect()->route('admin.blog-categories.index')->with('success', 'Blog category updated.');
    }

    public function destroy(BlogCategory $blogCategory): RedirectResponse
    {
        if ($blogCategory->posts()->exists()) {
            return back()->with('error', 'This category still has posts. Move them first, or make it inactive.');
        }

        $blogCategory->delete();
        log_activity('blog_category.deleted', null, 'Blog category deleted (#'.$blogCategory->id.')');

        return redirect()->route('admin.blog-categories.index')->with('success', 'Blog category deleted.');
    }

    private function form(BlogCategory $blogCategory): View
    {
        return view('admin.blog-categories.form', [
            'blogCategory' => $blogCategory,
        ]);
    }
}
