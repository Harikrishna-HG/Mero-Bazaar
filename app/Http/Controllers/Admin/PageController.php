<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageRequest;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    /** Pages with a fixed address in the store. @var list<string> */
    public const SYSTEM_SLUGS = ['about-us', 'privacy-policy', 'terms-and-conditions', 'shipping-policy', 'return-refund-policy', 'faq'];

    public function index(Request $request): View
    {
        return view('admin.pages.index', [
            'pages' => Page::query()
                ->when($request->filled('q'), fn ($q) => $q->whereAny(['title', 'slug'], 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('is_published', $request->input('status') === 'published'))
                ->orderBy('title')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Page(['is_published' => true]));
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $page = Page::create($request->payload());
        log_activity('page.created', $page, 'Page created');

        return redirect()->route('admin.pages.index')->with('success', 'Page created.');
    }

    public function edit(Page $page): View
    {
        return $this->form($page);
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $page->update($request->payload());
        log_activity('page.updated', $page, 'Page updated');

        return redirect()->route('admin.pages.index')->with('success', 'Page updated.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        if (in_array($page->slug, self::SYSTEM_SLUGS, true)) {
            return back()->with('error', 'Built-in pages are linked from the store and cannot be deleted. You can edit their content.');
        }

        $page->delete();
        log_activity('page.deleted', null, 'Page deleted (#'.$page->id.')');

        return redirect()->route('admin.pages.index')->with('success', 'Page deleted.');
    }

    private function form(Page $page): View
    {
        return view('admin.pages.form', [
            'page' => $page,
        ]);
    }
}
