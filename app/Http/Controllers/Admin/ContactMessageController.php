<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    /** @var list<string> */
    public const STATUSES = ['new', 'read', 'replied', 'closed'];

    public function index(Request $request): View
    {
        return view('admin.contact-messages.index', [
            'messages' => ContactMessage::when($request->filled('q'), fn ($q) => $q->whereAny(['name', 'email', 'subject'], 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function show(ContactMessage $contactMessage): View
    {
        if ($contactMessage->status === 'new') {
            $contactMessage->update(['status' => 'read']);
        }

        return view('admin.contact-messages.show', ['message' => $contactMessage->load(['user', 'replier'])]);
    }

    public function update(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($data['status'] === 'replied' && $contactMessage->replied_at === null) {
            $data += ['replied_at' => now(), 'replied_by' => $request->user()->id];
        }
        $contactMessage->update($data);
        log_activity('contact_message.updated', $contactMessage, 'Contact message marked '.$data['status']);

        return back()->with('success', 'Message updated.');
    }

    public function destroy(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->delete();
        log_activity('contact_message.deleted', null, 'Contact message deleted (#'.$contactMessage->id.')');

        return redirect()->route('admin.contact-messages.index')->with('success', 'Message deleted.');
    }
}
