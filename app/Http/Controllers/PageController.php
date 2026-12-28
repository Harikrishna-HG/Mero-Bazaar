<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Page;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $slug): View
    {
        return view('content.page', ['page' => Page::published()->where('slug', $slug)->firstOrFail()]);
    }

    public function faq(): View
    {
        return view('content.faq', [
            'groups' => Faq::active()->orderBy('sort_order')->get()->groupBy(fn (Faq $faq): string => $faq->category ?: 'General'),
        ]);
    }
}
