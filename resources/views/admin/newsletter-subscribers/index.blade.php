<x-admin-layout title="Newsletter subscribers">
    <x-admin.filters placeholder="Search e-mail" :statuses="['active' => 'Subscribed', 'unsubscribed' => 'Unsubscribed']" />
    <x-admin.table :headers="['E-mail', 'Name', 'Subscribed', 'Status', 'Actions']" :rows="$subscribers" empty="No subscribers">
        @foreach ($subscribers as $subscriber)<tr class="hover:bg-slate-50"><td class="table-td font-medium">{{ $subscriber->email }}</td><td class="table-td">{{ $subscriber->name ?? '–' }}</td><td class="table-td">{{ $subscriber->subscribed_at?->format('d M Y') }}</td><td class="table-td"><x-status-badge :status="$subscriber->status === 'active' ? 'active' : 'inactive'" :label="$subscriber->status === 'active' ? 'Subscribed' : 'Unsubscribed'" /></td><x-admin.actions :name="$subscriber->email" :delete="route('admin.newsletter-subscribers.destroy', $subscriber)">@if ($subscriber->status === 'active')<form method="POST" action="{{ route('admin.newsletter-subscribers.update', $subscriber) }}">@csrf @method('PATCH')<button class="btn-ghost btn-sm">Unsubscribe</button></form>@endif</x-admin.actions></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
