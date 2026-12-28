<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FaqRequest;
use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.faqs.index', [
            'faqs' => Faq::query()
                ->when($request->filled('q'), fn ($q) => $q->whereAny(['question', 'answer'], 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
                ->orderBy('category')->orderBy('sort_order')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Faq(['sort_order' => 0, 'is_active' => true]));
    }

    public function store(FaqRequest $request): RedirectResponse
    {
        $faq = Faq::create($request->payload());
        log_activity('faq.created', $faq, 'FAQ created');

        return redirect()->route('admin.faqs.index')->with('success', 'FAQ created.');
    }

    public function edit(Faq $faq): View
    {
        return $this->form($faq);
    }

    public function update(FaqRequest $request, Faq $faq): RedirectResponse
    {
        $faq->update($request->payload());
        log_activity('faq.updated', $faq, 'FAQ updated');

        return redirect()->route('admin.faqs.index')->with('success', 'FAQ updated.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();
        log_activity('faq.deleted', null, 'FAQ deleted (#'.$faq->id.')');

        return redirect()->route('admin.faqs.index')->with('success', 'FAQ deleted.');
    }

    private function form(Faq $faq): View
    {
        return view('admin.faqs.form', [
            'faq' => $faq,
            'groups' => Faq::whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
        ]);
    }
}
