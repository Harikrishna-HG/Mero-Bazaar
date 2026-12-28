<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\ContactMessage;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('content.contact');
    }

    public function store(ContactRequest $request, NotificationService $notifications): RedirectResponse
    {
        // Honeypot: people never see this field. Bots get the normal reply and nothing is stored.
        if (! $request->filled('website')) {
            $message = ContactMessage::create([
                ...$request->validated(),
                'user_id' => $request->user()?->id,
                'status' => 'new',
                'ip_address' => $request->ip(),
            ]);
            $notifications->contactMessageReceived($message);
        }

        return redirect()->route('contact')->with('success', 'Thank you. Your message was sent and we will reply by e-mail.');
    }
}
