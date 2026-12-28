<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AnnouncementRequest;
use App\Models\User;
use App\Notifications\StoreNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function create(): View
    {
        return view('admin.announcements.create');
    }

    /**
     * Customer announcements use the "promotions" category, so each customer's preferences are respected.
     */
    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $data = $request->payload();
        $toCustomers = $data['audience'] === 'customers';
        $query = $toCustomers ? User::customers()->active() : User::admins()->active();
        $count = $query->count();

        $query->chunkById(200, fn ($users) => Notification::send($users, new StoreNotification(
            title: $data['title'],
            message: $data['message'],
            actionUrl: $data['action_url'] ?? null,
            actionText: isset($data['action_url']) ? 'View' : null,
            category: $toCustomers ? 'marketing' : 'general',
        )));
        log_activity('announcement.sent', null, 'Announcement: '.$data['title'], ['audience' => $data['audience'], 'accounts' => $count]);

        return redirect()->route('admin.notifications.index')->with('success', "Announcement sent to {$count} accounts, following each person's preferences.");
    }
}
