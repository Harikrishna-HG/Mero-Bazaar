<x-admin-layout :title="$administrator->exists ? 'Edit administrator' : 'Add administrator'">
    <x-admin.form :action="$administrator->exists ? route('admin.administrators.update', $administrator) : route('admin.administrators.store')" :method="$administrator->exists ? 'PUT' : 'POST'" :cancel="route('admin.administrators.index')">
        <x-admin.panel columns><x-admin.account-fields :account="$administrator"><x-form.select name="role" label="Role" :options="['admin' => 'Admin', 'super_admin' => 'Super Admin']" :value="$administrator->role" required help="Super Admins also manage payment gateways, administrators and the audit log." /></x-admin.account-fields></x-admin.panel>
    </x-admin.form>
</x-admin-layout>
