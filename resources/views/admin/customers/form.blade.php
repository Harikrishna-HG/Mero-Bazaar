<x-admin-layout :title="$customer->exists ? 'Edit customer' : 'Add customer'">
    <x-admin.form :action="$customer->exists ? route('admin.customers.update', $customer) : route('admin.customers.store')" :method="$customer->exists ? 'PUT' : 'POST'" :cancel="$customer->exists ? route('admin.customers.show', $customer) : route('admin.customers.index')">
        <x-admin.panel columns><x-admin.account-fields :account="$customer" /></x-admin.panel>
    </x-admin.form>
</x-admin-layout>
