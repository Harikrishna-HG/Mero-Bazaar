<x-admin-layout :title="$coupon->exists ? 'Edit coupon' : 'Create coupon'">
    <x-admin.form :action="$coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store')" :method="$coupon->exists ? 'PUT' : 'POST'" :cancel="route('admin.coupons.index')">
        <x-admin.panel columns>
            <x-form.input name="code" label="Code" :value="$coupon->code" required maxlength="40" class="uppercase" />
            <x-form.input name="name" label="Name" :value="$coupon->name" maxlength="120" />
            <x-form.select name="type" label="Type" :options="['percentage' => 'Percentage', 'fixed' => 'Fixed amount (Rs.)']" :value="$coupon->type" required />
            <x-form.input name="value" label="Value" inputmode="decimal" :value="$coupon->value ? ($coupon->isPercentage() ? $coupon->value : money_input($coupon->value)) : null" required help="A whole percentage from 1 to 100, or an amount in rupees." />
            <x-form.input name="min_order_amount" label="Minimum order (Rs.)" inputmode="decimal" :value="$coupon->min_order_amount ? money_input($coupon->min_order_amount) : null" />
            <x-form.input name="max_discount_amount" label="Maximum discount (Rs.)" inputmode="decimal" :value="$coupon->max_discount_amount ? money_input($coupon->max_discount_amount) : null" help="Limits percentage coupons." />
            <x-form.input name="usage_limit" label="Total uses allowed" type="number" min="1" :value="$coupon->usage_limit" help="Leave empty for no limit." />
            <x-form.input name="per_user_limit" label="Uses per customer" type="number" min="1" :value="$coupon->per_user_limit" />
            <x-form.input name="starts_at" label="Starts" type="datetime-local" :value="$coupon->starts_at?->format('Y-m-d\TH:i')" />
            <x-form.input name="expires_at" label="Ends" type="datetime-local" :value="$coupon->expires_at?->format('Y-m-d\TH:i')" />
            <div class="sm:col-span-2"><x-form.input name="description" label="Description" :value="$coupon->description" maxlength="255" /></div>
            <x-form.checkbox name="is_active" label="Active" :checked="$coupon->is_active" />
        </x-admin.panel>
    </x-admin.form>
</x-admin-layout>
