<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $notifications = $user->notifications()->latest()->paginate(20);
        $unreadCount = $user->unreadNotifications()->count();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $notifications->items(),
                'unread_count' => $unreadCount,
            ]);
        }

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'isAdminArea' => $request->is('admin/*'),
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function preferences(Request $request): View
    {
        return view('notifications.preferences', [
            'preference' => $request->user()->preference(),
            'isAdminArea' => $request->is('admin/*'),
        ]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $request->validate([
            'order_updates' => ['nullable', 'boolean'],
            'payment_updates' => ['nullable', 'boolean'],
            'product_alerts' => ['nullable', 'boolean'],
            'promotions' => ['nullable', 'boolean'],
            'newsletter' => ['nullable', 'boolean'],
            'email_notifications' => ['nullable', 'boolean'],
            'in_app_notifications' => ['nullable', 'boolean'],
        ]);

        $preference = $request->user()->preference();
        $preference->update([
            'order_updates' => $request->boolean('order_updates'),
            'payment_updates' => $request->boolean('payment_updates'),
            'product_alerts' => $request->boolean('product_alerts'),
            'promotions' => $request->boolean('promotions'),
            'newsletter' => $request->boolean('newsletter'),
            'email_notifications' => $request->boolean('email_notifications'),
            'in_app_notifications' => $request->boolean('in_app_notifications'),
        ]);

        return back()->with('status', 'Notification preferences updated.');
    }

    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'All notifications marked as read.');
    }

    public function markRead(Request $request, string $id): RedirectResponse|JsonResponse
    {
        // Scoped strictly to the authenticated user's notifications (IDOR-safe).
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();
        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        $targetUrl = $notification->data['action_url'] ?? $notification->data['url'] ?? null;
        if (is_string($targetUrl) && str_starts_with($targetUrl, '/') && ! str_starts_with($targetUrl, '//')) {
            return redirect()->to($targetUrl);
        }

        return back();
    }

    public function destroy(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'Notification removed.');
    }
}
