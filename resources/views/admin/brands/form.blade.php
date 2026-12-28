<x-admin-layout :title="$brand->exists ? 'Edit brand' : 'Add brand'">
    <x-admin.form :action="$brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store')" :method="$brand->exists ? 'PUT' : 'POST'" :cancel="route('admin.brands.index')">
        <x-admin.panel columns>
            <x-form.input name="name" label="Name" :value="$brand->name" required maxlength="120" />
            <x-form.input name="slug" label="Web address (slug)" :value="$brand->slug" maxlength="140" help="Leave empty to create it from the name." />
            <x-form.input name="website" label="Website" type="url" :value="$brand->website" maxlength="190" />
            <x-form.input name="sort_order" label="Display order" type="number" min="0" :value="$brand->sort_order" required />
            <div class="sm:col-span-2"><x-form.textarea name="description" label="Description" :value="$brand->description" /></div>
            <x-form.image name="logo" label="Logo" :current="$brand->logo ? $brand->logoUrl() : null" />
            <div class="space-y-3"><x-form.checkbox name="is_active" label="Active" :checked="$brand->is_active" /><x-form.checkbox name="is_featured" label="Featured on the home page" :checked="$brand->is_featured" /></div>
        </x-admin.panel>
        <x-admin.seo-fields :model="$brand" />
    </x-admin.form>
</x-admin-layout>
