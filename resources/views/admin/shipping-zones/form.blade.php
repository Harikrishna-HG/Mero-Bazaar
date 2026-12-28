<x-admin-layout :title="$shippingZone->exists ? 'Edit shipping zone' : 'Add shipping zone'">
    <x-admin.form :action="$shippingZone->exists ? route('admin.shipping-zones.update', $shippingZone) : route('admin.shipping-zones.store')" :method="$shippingZone->exists ? 'PUT' : 'POST'" :cancel="route('admin.shipping-zones.index')">
        <x-admin.panel columns>
            <x-form.select name="shipping_method_id" label="Shipping method" :options="$methods" :value="$shippingZone->shipping_method_id" required />
            <x-form.input name="name" label="Name" :value="$shippingZone->name" required maxlength="120" />
            <x-form.select name="province" label="Province" :options="$provinces" :value="$shippingZone->province" placeholder="All Nepal" />
            <x-form.input name="district" label="District" :value="$shippingZone->district" maxlength="80" help="Leave empty to cover the whole province." />
            <x-form.input name="rate" label="Rate (Rs.)" inputmode="decimal" :value="$shippingZone->exists ? money_input($shippingZone->rate) : null" required />
            <x-form.input name="free_shipping_threshold" label="Free delivery above (Rs.)" inputmode="decimal" :value="$shippingZone->free_shipping_threshold !== null ? money_input($shippingZone->free_shipping_threshold) : null" help="Leave empty to use the store setting." />
            <x-form.input name="estimated_days_min" label="Fastest delivery (days)" type="number" min="0" :value="$shippingZone->estimated_days_min" />
            <x-form.input name="estimated_days_max" label="Slowest delivery (days)" type="number" min="0" :value="$shippingZone->estimated_days_max" />
            <x-form.checkbox name="is_active" label="Active" :checked="$shippingZone->is_active" />
        </x-admin.panel>
    </x-admin.form>
</x-admin-layout>
