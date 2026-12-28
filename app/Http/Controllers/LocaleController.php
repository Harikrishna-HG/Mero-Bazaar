<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale): RedirectResponse
    {
        Validator::make(['locale' => $locale], ['locale' => 'in:en,ne'])->validate();

        $request->session()->put('locale', $locale);

        $fallbackName = $request->user()?->isAdmin() ? 'admin.dashboard' : 'home';
        $fallback = Route::has($fallbackName) ? route($fallbackName) : url('/');
        $previous = (string) url()->previous();
        $target = $previous !== '' && str_starts_with($previous, url('/')) ? $previous : $fallback;

        return redirect()->to($target)->with(
            'success',
            $locale === 'ne' ? 'भाषा नेपालीमा परिवर्तन गरियो।' : 'Language switched to English.'
        );
    }
}
