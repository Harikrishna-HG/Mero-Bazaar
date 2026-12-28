@props(['unread' => 0, 'historyUrl'])

<div class="relative" x-data="notificationBell(@js(['unread' => $unread, 'countUrl' => route('notifications.unread-count'), 'listUrl' => route('notifications.index'), 'readAllUrl' => route('notifications.read-all')]))" @click.outside="open = false" @keydown.escape="open = false">
    <button type="button" class="btn-ghost relative" @click="toggle()" :aria-expanded="open" :aria-label="`Notifications (${unread} unread)`" aria-label="Notifications">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
        <span x-show="unread > 0" x-cloak x-text="unread > 99 ? '99+' : unread" class="absolute -right-0.5 -top-0.5 inline-flex min-w-[18px] items-center justify-center rounded-full bg-emerald-700 px-1 text-[10px] font-bold text-white"></span>
    </button>
    <div x-show="open" x-cloak class="fixed inset-x-4 top-20 z-50 rounded-xl border border-slate-200 bg-white shadow-xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2 sm:w-80">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3"><p class="text-sm font-bold">Notifications</p><button type="button" x-show="unread > 0" @click="markAllRead()" class="text-xs font-semibold text-brand-700 hover:underline">Mark all as read</button></div>
        <p x-show="loading" class="px-4 py-6 text-center text-sm text-slate-600">Loading…</p>
        <p x-show="! loading && items.length === 0" class="px-4 py-6 text-center text-sm text-slate-600">No notifications yet.</p>
        <ul x-show="! loading" class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
            <template x-for="item in items" :key="item.id">
                <li><form method="POST" :action="`{{ url('/notifications') }}/${item.id}/read`">@csrf<button class="block w-full px-4 py-3 text-left hover:bg-slate-50" :class="item.read_at || 'bg-brand-50/60'"><span class="block text-sm font-semibold text-slate-900" x-text="item.data.title"></span><span class="mt-0.5 line-clamp-2 block text-xs text-slate-600" x-text="item.data.message"></span></button></form></li>
            </template>
        </ul>
        <a href="{{ $historyUrl }}" class="block border-t border-slate-100 px-4 py-2.5 text-center text-sm font-semibold text-brand-700 hover:bg-slate-50">View all</a>
    </div>
</div>
