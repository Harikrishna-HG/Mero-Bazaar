<x-account-layout :title="$address->exists ? 'Edit address' : 'Add address'">
    <h1 class="text-xl font-extrabold">{{ $address->exists ? 'Edit address' : 'Add address' }}</h1>
    <form method="POST" action="{{ $address->exists ? route('account.addresses.update', $address) : route('account.addresses.store') }}" class="card mt-5 space-y-5 p-5">
        @csrf @if ($address->exists) @method('PUT') @endif
        <x-form.input name="label" label="Label" :value="$address->label ?? 'Home'" required maxlength="40" />
        <x-address-fields :address="$address->exists ? $address : null">
            <x-form.select name="province" label="Province" :options="array_combine($provinces, $provinces)" :value="$address->province" placeholder="Select province" required />
            <x-form.input name="district" label="District" :value="$address->district" required maxlength="80" />
        </x-address-fields>
        <x-form.checkbox name="is_default" label="Use as my default address" :checked="$address->is_default" />
        <div class="flex gap-3"><button class="btn-primary">Save address</button><a href="{{ route('account.addresses.index') }}" class="btn-outline">Cancel</a></div>
    </form>
</x-account-layout>
