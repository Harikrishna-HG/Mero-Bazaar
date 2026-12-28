<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    /**
     * The reply is identical for new and existing addresses so the list cannot be probed.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $subscriber = NewsletterSubscriber::firstOrNew(['email' => mb_strtolower($data['email'])]);

        if ($subscriber->status !== 'active' || ! $subscriber->exists) {
            $subscriber->fill([
                'token' => $subscriber->token ?: Str::random(64),
                'status' => 'active',
                'subscribed_at' => now(),
                'unsubscribed_at' => null,
            ])->save();
        }

        return back()->with('success', 'You are subscribed to Mero Bazaar deals and updates.');
    }

    public function confirmUnsubscribe(string $token): View
    {
        return view('content.unsubscribe', ['subscriber' => NewsletterSubscriber::where('token', $token)->firstOrFail()]);
    }

    public function unsubscribe(string $token): RedirectResponse
    {
        NewsletterSubscriber::where('token', $token)->firstOrFail()
            ->update(['status' => 'unsubscribed', 'unsubscribed_at' => now()]);

        return redirect()->route('home')->with('success', 'You have been unsubscribed.');
    }
}
