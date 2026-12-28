<x-admin-layout :title="$message->subject">
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <x-admin.panel><x-admin.details :items="['From' => $message->name, 'E-mail' => $message->email, 'Phone' => $message->phone, 'Received' => $message->created_at->format('d M Y, h:i A'), 'Marked replied by' => $message->replier?->name]" /><p class="max-w-prose whitespace-pre-line border-t border-slate-100 pt-4 text-slate-800">{{ $message->message }}</p><a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}" class="btn-primary btn-sm">Reply by e-mail</a></x-admin.panel>
        <x-admin.panel title="Follow-up"><form method="POST" action="{{ route('admin.contact-messages.update', $message) }}" class="space-y-4">@csrf @method('PATCH')<x-form.select name="status" label="Status" :options="collect(App\Http\Controllers\Admin\ContactMessageController::STATUSES)->mapWithKeys(fn ($s) => [$s => ucfirst($s)])" :value="$message->status" required /><x-form.textarea name="admin_notes" label="Internal notes" :value="$message->admin_notes" maxlength="2000" /><button class="btn-outline">Save</button></form></x-admin.panel>
    </div>
</x-admin-layout>
