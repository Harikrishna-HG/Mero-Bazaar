<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsletterSubscriberController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.newsletter-subscribers.index', [
            'subscribers' => NewsletterSubscriber::when($request->filled('q'), fn ($q) => $q->whereAny(['email', 'name'], 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    /**
     * Administrators can unsubscribe somebody on request, but only the person can subscribe again.
     */
    public function update(NewsletterSubscriber $newsletterSubscriber): RedirectResponse
    {
        $newsletterSubscriber->update(['status' => 'unsubscribed', 'unsubscribed_at' => now()]);
        log_activity('newsletter.unsubscribed', $newsletterSubscriber, 'Subscriber unsubscribed by an administrator');

        return back()->with('success', 'Subscriber unsubscribed.');
    }

    public function destroy(NewsletterSubscriber $newsletterSubscriber): RedirectResponse
    {
        $newsletterSubscriber->delete();
        log_activity('newsletter.deleted', null, 'Subscriber deleted (#'.$newsletterSubscriber->id.')');

        return back()->with('success', 'Subscriber deleted.');
    }
}
