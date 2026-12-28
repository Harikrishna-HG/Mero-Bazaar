<x-admin-layout :title="$shippingMethod->exists ? 'Edit shipping method' : 'Add shipping method'">
    <x-admin.form :action="$shippingMethod->exists ? route('admin.shipping-methods.update', $shippingMethod) : route('admin.shipping-methods.store')" :method="$shippingMethod->exists ? 'PUT' : 'POST'" :cancel="route('admin.shipping-methods.index')">
        <x-admin.panel columns>
            <x-form.input name="name" label="Name" :value="$shippingMethod->name" required maxlength="120" />
            <x-form.input name="code" label="Code" :value="$shippingMethod->code" required maxlength="40" />
            <x-form.input name="base_rate" label="Base rate (Rs.)" inputmode="decimal" :value="$shippingMethod->exists ? money_input($shippingMethod->base_rate) : null" required help="Used when the method has no zones." />
            <x-form.input name="sort_order" label="Display order" type="number" min="0" :value="$shippingMethod->sort_order" required />
            <x-form.input name="estimated_days_min" label="Fastest delivery (days)" type="number" min="0" :value="$shippingMethod->estimated_days_min" required />
            <x-form.input name="estimated_days_max" label="Slowest delivery (days)" type="number" min="0" :value="$shippingMethod->estimated_days_max" required />
            <div class="sm:col-span-2"><x-form.input name="description" label="Description" :value="$shippingMethod->description" maxlength="255" /></div>
            <x-form.checkbox name="is_active" label="Active" :checked="$shippingMethod->is_active" />
        </x-admin.panel>
    </x-admin.form>
</x-admin-layout>
