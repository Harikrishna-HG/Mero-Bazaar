<x-admin-layout :title="$page->exists ? 'Edit page' : 'Add page'">
    <x-admin.form :action="$page->exists ? route('admin.pages.update', $page) : route('admin.pages.store')" :method="$page->exists ? 'PUT' : 'POST'" :cancel="route('admin.pages.index')">
        <x-admin.panel>
            <x-form.input name="title" label="Title" :value="$page->title" required maxlength="190" />
            <x-form.input name="slug" label="Web address (slug)" :value="$page->slug" maxlength="190" help="Leave empty to create it from the title. Built-in pages keep their address." />
            <x-form.input name="excerpt" label="Summary" :value="$page->excerpt" maxlength="255" />
            <x-form.textarea name="content" label="Content" :value="$page->content" required rows="16" help="Basic HTML is allowed. Scripts are removed." />
            <x-form.checkbox name="is_published" label="Published" :checked="$page->is_published" />
        </x-admin.panel>
        <x-admin.seo-fields :model="$page" />
    </x-admin.form>
</x-admin-layout>
