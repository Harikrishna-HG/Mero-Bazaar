<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\StoresImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    use StoresImages;

    public function index(Request $request): View
    {
        return view('admin.categories.index', [
            'categories' => Category::with('parent')->withCount('products')
                ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
                ->orderBy('sort_order')->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Category(['is_active' => true, 'sort_order' => 0]));
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = Category::create([...$request->payload(), 'image' => $this->storeImage($request, 'image', 'categories')]);
        log_activity('category.created', $category, 'Category created');

        return redirect()->route('admin.categories.index')->with('success', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return $this->form($category);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update([...$request->payload(), 'image' => $this->storeImage($request, 'image', 'categories', $category->image)]);
        log_activity('category.updated', $category, 'Category updated');

        return redirect()->route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists() || $category->children()->exists()) {
            return back()->with('error', 'This category still has products or subcategories. Move them first, or make it inactive.');
        }

        $category->delete();
        log_activity('category.deleted', null, 'Category deleted: '.$category->name);

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted.');
    }

    private function form(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'parents' => Category::when($category->exists, fn ($q) => $q->whereKeyNot($category->id))->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
