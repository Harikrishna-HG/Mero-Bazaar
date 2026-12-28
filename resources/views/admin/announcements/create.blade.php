<x-admin-layout title="Send announcement">
    <x-admin.form :action="route('admin.announcements.store')" :cancel="route('admin.notifications.index')" submit="Send announcement">
        <x-admin.panel>
            <x-form.select name="audience" label="Send to" :options="['customers' => 'All active customers', 'admins' => 'All administrators']" required />
            <x-form.input name="title" label="Title" required maxlength="120" />
            <x-form.textarea name="message" label="Message" required rows="4" maxlength="500" />
            <x-form.input name="action_url" label="Link (optional)" maxlength="190" help="A store path such as /shop" />
            <p class="text-xs text-slate-500">Customers who turned promotions off will not receive it. E-mail copies are queued.</p>
        </x-admin.panel>
    </x-admin.form>
</x-admin-layout>
