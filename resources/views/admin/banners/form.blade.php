<x-admin-layout :title="$banner->exists ? 'Edit banner' : 'Add banner'">
    <x-admin.form :action="$banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store')" :method="$banner->exists ? 'PUT' : 'POST'" :cancel="route('admin.banners.index')">
        <x-admin.panel columns>
            <x-form.input name="title" label="Title" :value="$banner->title" required maxlength="120" />
            <x-form.input name="subtitle" label="Subtitle" :value="$banner->subtitle" maxlength="190" />
            <x-form.input name="badge_text" label="Badge" :value="$banner->badge_text" maxlength="40" />
            <x-form.select name="placement" label="Place" :options="['hero' => 'Home slider', 'promo' => 'Home promotion']" :value="$banner->placement" required />
            <div class="sm:col-span-2"><x-form.textarea name="description" label="Description" :value="$banner->description" rows="3" maxlength="500" /></div>
            <x-form.image name="image" label="Image" :current="$banner->image ? $banner->imageUrl() : null" :required="! $banner->exists" />
            <x-form.image name="mobile_image" label="Phone image (optional)" :current="$banner->mobile_image ? $banner->mobileImageUrl() : null" />
            <x-form.input name="cta_text" label="Button text" :value="$banner->cta_text" maxlength="40" />
            <x-form.input name="cta_url" label="Button link" :value="$banner->cta_url" help="A store path such as /shop, or a full https:// address." />
            <x-form.input name="secondary_cta_text" label="Second button text" :value="$banner->secondary_cta_text" maxlength="40" />
            <x-form.input name="secondary_cta_url" label="Second button link" :value="$banner->secondary_cta_url" />
            <x-form.input name="starts_at" label="Show from" type="datetime-local" :value="$banner->starts_at?->format('Y-m-d\TH:i')" />
            <x-form.input name="ends_at" label="Show until" type="datetime-local" :value="$banner->ends_at?->format('Y-m-d\TH:i')" />
            <x-form.input name="sort_order" label="Display order" type="number" min="0" :value="$banner->sort_order" required />
            <x-form.checkbox name="is_active" label="Active" :checked="$banner->is_active" />
        </x-admin.panel>
    </x-admin.form>
</x-admin-layout>
