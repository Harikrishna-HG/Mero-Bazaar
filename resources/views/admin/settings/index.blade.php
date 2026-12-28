@php
    $value = fn (string $key, mixed $default = null) => $values[$key] ?? $default;
@endphp

<x-admin-layout title="Store settings">
    <x-admin.form :action="route('admin.settings.update')" method="PUT" :cancel="route('admin.dashboard')" submit="Save settings">
        <x-admin.panel title="Store" columns>
            <x-form.input name="store_name" label="Store name" :value="$value('store_name')" required maxlength="80" />
            <x-form.input name="store_tagline" label="Tagline" :value="$value('store_tagline')" maxlength="160" />
            <div class="sm:col-span-2"><x-form.input name="announcement_text" label="Announcement bar" :value="$value('announcement_text')" maxlength="160" help="Leave empty to show the tagline." /></div>
            <x-form.image name="store_logo" label="Logo" :current="$value('store_logo') ? Storage::disk('public')->url($value('store_logo')) : null" />
            <x-form.image name="store_favicon" label="Browser icon" :current="$value('store_favicon') ? Storage::disk('public')->url($value('store_favicon')) : null" />
            <x-form.input name="store_email" label="E-mail" type="email" :value="$value('store_email')" required />
            <x-form.input name="store_phone" label="Phone" :value="$value('store_phone')" required maxlength="30" />
            <div class="sm:col-span-2"><x-form.input name="store_address" label="Address" :value="$value('store_address')" required maxlength="190" /></div>
        </x-admin.panel>
        <x-admin.panel title="Social links" columns>
            @foreach (['facebook_url' => 'Facebook', 'instagram_url' => 'Instagram', 'tiktok_url' => 'TikTok', 'youtube_url' => 'YouTube'] as $key => $label)<x-form.input :name="$key" :label="$label" type="url" :value="$value($key)" />@endforeach
        </x-admin.panel>
        <x-admin.panel title="Search engines"><x-form.textarea name="store_meta_description" label="Default page description" :value="$value('store_meta_description')" rows="2" maxlength="170" /></x-admin.panel>
        <x-admin.panel title="Orders and stock" columns>
            <x-form.input name="currency" label="Currency" value="NPR" disabled help="The store and both payment gateways work in Nepali rupees." />
            <x-form.input name="free_shipping_threshold" label="Free delivery above (Rs.)" inputmode="decimal" :value="money_input((int) $value('free_shipping_threshold', 0))" required help="Enter 0 to turn free delivery off." />
            <x-form.input name="return_window_days" label="Return period (days)" type="number" min="1" max="60" :value="$value('return_window_days', 7)" required />
            <x-form.input name="low_stock_threshold" label="Default low-stock alert" type="number" min="0" :value="$value('low_stock_threshold', 5)" required help="Used for new products." />
        </x-admin.panel>
        <x-admin.panel title="Administrator alerts">
            @foreach (['alert_new_orders' => 'New orders', 'alert_payments' => 'Payments received or failed', 'alert_registrations' => 'New customer registrations', 'alert_low_stock' => 'Low or empty stock', 'alert_reviews' => 'Reviews waiting for approval'] as $key => $label)<x-form.checkbox :name="$key" :label="$label" :checked="$value($key, true)" />@endforeach
        </x-admin.panel>
        @can('manage-sensitive-settings')
            <x-admin.panel title="Super Admin only" columns>
                <x-form.input name="tax_rate" label="VAT rate (%)" inputmode="decimal" :value="sprintf('%d.%02d', intdiv((int) $value('tax_rate_bps', 1300), 100), (int) $value('tax_rate_bps', 1300) % 100)" required />
                <x-form.input name="reservation_ttl_minutes" label="Hold unpaid orders for (minutes)" type="number" min="10" max="1440" :value="$value('reservation_ttl_minutes', 30)" required />
                <x-form.checkbox name="tax_enabled" label="Add VAT to orders" :checked="$value('tax_enabled', false)" />
                <x-form.checkbox name="store_maintenance_mode" label="Maintenance mode" :checked="$value('store_maintenance_mode', false)" help="Customers see a maintenance page. Administrators can still log in." />
            </x-admin.panel>
        @endcan
    </x-admin.form>
</x-admin-layout>
