<x-admin-layout title="Contact messages">
    <x-admin.filters placeholder="Name, e-mail or subject" :statuses="collect(App\Http\Controllers\Admin\ContactMessageController::STATUSES)->mapWithKeys(fn ($s) => [$s => ucfirst($s)])->all()" />
    <x-admin.table :headers="['From', 'Subject', 'Received', 'Status', 'Actions']" :rows="$messages" empty="No messages">
        @foreach ($messages as $message)<tr class="hover:bg-slate-50"><td class="table-td"><span class="font-semibold">{{ $message->name }}</span><span class="block text-xs text-slate-500">{{ $message->email }}</span></td><td class="table-td max-w-sm truncate">{{ $message->subject }}</td><td class="table-td">{{ $message->created_at->format('d M Y, h:i A') }}</td><td class="table-td"><x-status-badge :status="$message->status === 'new' ? 'pending' : $message->status" :label="ucfirst($message->status)" /></td><x-admin.actions :name="$message->subject" :view="route('admin.contact-messages.show', $message)" :delete="route('admin.contact-messages.destroy', $message)" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
