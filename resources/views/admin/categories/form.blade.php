<x-admin-layout :title="$category->exists ? 'Edit category' : 'Add category'">
    <x-admin.form :action="$category->exists ? route('admin.categories.update', $category) : route('admin.categories.store')" :method="$category->exists ? 'PUT' : 'POST'" :cancel="route('admin.categories.index')">
        <x-admin.panel columns>
            <x-form.input name="name" label="Name" :value="$category->name" required maxlength="120" />
            <x-form.input name="slug" label="Web address (slug)" :value="$category->slug" maxlength="140" help="Leave empty to create it from the name." />
            <x-form.select name="parent_id" label="Parent category" :options="$parents" :value="$category->parent_id" placeholder="None (top level)" />
            <x-form.input name="sort_order" label="Display order" type="number" min="0" :value="$category->sort_order" required />
            <div class="sm:col-span-2"><x-form.textarea name="description" label="Description" :value="$category->description" /></div>
            <x-form.image name="image" label="Image" :current="$category->image ? $category->imageUrl() : null" />
            <div class="space-y-3"><x-form.checkbox name="is_active" label="Active" :checked="$category->is_active" /><x-form.checkbox name="is_featured" label="Featured on the home page" :checked="$category->is_featured" /></div>
        </x-admin.panel>
        <x-admin.seo-fields :model="$category" />
    </x-admin.form>
</x-admin-layout>
