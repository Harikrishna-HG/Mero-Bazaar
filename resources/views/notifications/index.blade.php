@php
    $layoutComponent = ($isAdminArea ?? false) ? 'admin-layout' : 'account-layout';
@endphp

<x-dynamic-component :component="$layoutComponent" title="Notifications">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <{{ $h = request()->routeIs('admin.*') ? 'h2' : 'h1' }} class="text-xl font-extrabold text-slate-900">Notifications</{{ $h }}>
            <p class="text-sm text-slate-600">You have {{ (int) $unreadCount }} unread notification{{ $unreadCount == 1 ? '' : 's' }}.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route(($isAdminArea ?? false) ? 'admin.notifications.preferences' : 'notifications.preferences') }}" class="btn-outline btn-sm">Preferences</a>
            @if ($isAdminArea ?? false)
                <a href="{{ route('admin.announcements.create') }}" class="btn-outline btn-sm">Send announcement</a>
            @endif
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn-primary btn-sm">Mark all as read</button>
                </form>
            @endif
        </div>
    </div>

    @if ($notifications->isEmpty())
        <x-empty-state title="No notifications yet" description="Order updates, payment confirmations, and security alerts will appear here." />
    @else
        <div class="space-y-3">
            @foreach ($notifications as $notification)
                @php
                    $data = is_array($notification->data) ? $notification->data : [];
                    $title = $data['title'] ?? 'Notification';
                    $message = $data['message'] ?? ($data['body'] ?? '');
                    $category = $data['category'] ?? 'general';
                    $isUnread = $notification->read_at === null;
                @endphp
                <div class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between {{ $isUnread ? 'border-brand-200 bg-brand-50/40' : '' }}">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($isUnread)
                                <span class="h-2 w-2 rounded-full bg-brand-600" aria-label="Unread"></span>
                            @endif
                            <span class="badge bg-slate-100 text-slate-700">{{ ucfirst((string) $category) }}</span>
                            <span class="text-xs text-slate-400">{{ $notification->created_at?->diffForHumans() }}</span>
                        </div>
                        <h2 class="mt-1.5 text-sm font-bold text-slate-900">{{ $title }}</h2>
                        @if ($message)
                            <p class="mt-1 text-sm text-slate-600">{{ $message }}</p>
                        @endif
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        @if ($isUnread)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="btn-outline btn-sm">{{ ! empty($data['action_url']) ? 'Open & Mark Read' : 'Mark Read' }}</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('notifications.destroy', $notification->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-ghost btn-sm text-rose-600" aria-label="Delete notification">Delete</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $notifications->links() }}
        </div>
    @endif
</x-dynamic-component>
