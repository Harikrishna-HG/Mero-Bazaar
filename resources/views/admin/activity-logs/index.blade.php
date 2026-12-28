<x-admin-layout title="Audit log">
    <x-admin.filters placeholder="Action, detail or person"><x-admin.date-range /></x-admin.filters>
    <x-admin.table :headers="['Time', 'Person', 'Action', 'Description', 'Details', 'IP address']" :rows="$logs" empty="No activity recorded">
        @foreach ($logs as $log)<tr><td class="table-td">{{ $log->created_at->format('d M Y, h:i:s A') }}</td><td class="table-td">{{ $log->user?->name ?? 'System' }}</td><td class="table-td font-mono text-xs">{{ $log->action }}</td><td class="table-td !whitespace-normal">{{ $log->description }}</td><td class="table-td !whitespace-normal"><span class="break-all font-mono text-xs text-slate-600">{{ $log->properties ? json_encode($log->properties, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '–' }}</span></td><td class="table-td">{{ $log->ip_address }}</td></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
