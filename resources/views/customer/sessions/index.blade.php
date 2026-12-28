<x-account-layout title="Active sessions">
    <h1 class="text-xl font-extrabold">Active sessions</h1>
    <ul class="card mt-5 divide-y divide-slate-100 text-sm">
        @forelse ($sessions as $session)
            <li class="flex flex-wrap items-center justify-between gap-2 p-4"><span class="min-w-0"><span class="block truncate font-medium">{{ Str::limit($session['agent'] ?: 'Unknown device', 90) }}</span><span class="text-xs text-slate-500">{{ $session['ip'] }} · active {{ $session['last_active']->diffForHumans() }}</span></span>@if ($session['is_current'])<span class="badge bg-emerald-100 text-emerald-800">This device</span>@endif</li>
        @empty
            <li class="p-4 text-slate-600">No session records are available.</li>
        @endforelse
    </ul>
    <form method="POST" action="{{ route('account.sessions.destroy-others') }}" class="card mt-5 max-w-md space-y-4 p-5">@csrf @method('DELETE')<h2 class="font-bold">Sign out everywhere else</h2><x-form.input name="password" label="Current password" type="password" required autocomplete="current-password" /><button class="btn-danger">Sign out other sessions</button></form>
</x-account-layout>
