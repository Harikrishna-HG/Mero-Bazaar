<x-admin-layout title="Stock movements">
    <x-admin.filters placeholder="Search product or SKU" :statuses="$types->mapWithKeys(fn ($t) => [$t => ucfirst(str_replace('_', ' ', $t))])->all()" />
    <x-admin.movements :movements="$movements" with-product />
</x-admin-layout>
