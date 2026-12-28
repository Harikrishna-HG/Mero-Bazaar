<x-admin-layout :title="$blogCategory->exists ? 'Edit blog category' : 'Add blog category'">
    <x-admin.form :action="$blogCategory->exists ? route('admin.blog-categories.update', $blogCategory) : route('admin.blog-categories.store')" :method="$blogCategory->exists ? 'PUT' : 'POST'" :cancel="route('admin.blog-categories.index')">
        <x-admin.panel>
            <x-form.input name="name" label="Name" :value="$blogCategory->name" required maxlength="120" />
            <x-form.input name="slug" label="Web address (slug)" :value="$blogCategory->slug" maxlength="140" help="Leave empty to create it from the name." />
            <x-form.textarea name="description" label="Description" :value="$blogCategory->description" />
            <x-form.checkbox name="is_active" label="Active" :checked="$blogCategory->is_active" />
        </x-admin.panel>
    </x-admin.form>
</x-admin-layout>
