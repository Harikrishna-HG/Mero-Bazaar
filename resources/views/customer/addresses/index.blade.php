<x-account-layout title="Saved addresses">
    <div class="flex items-center justify-between"><h1 class="text-xl font-extrabold">Saved addresses</h1><a href="{{ route('account.addresses.create') }}" class="btn-primary btn-sm">Add address</a></div>
    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        @forelse ($addresses as $address)
            <article class="card flex flex-col p-5 text-sm">
                <h2 class="flex items-center gap-2 font-bold">{{ $address->label }} @if ($address->is_default)<span class="badge bg-brand-100 text-brand-800">Default</span>@endif</h2>
                <p class="mt-2 flex-1 text-slate-700">{{ $address->full_name }}<br>{{ $address->phone }}<br>{{ $address->formatted() }}</p>
                <div class="mt-4 flex gap-2"><a href="{{ route('account.addresses.edit', $address) }}" class="btn-outline btn-sm">Edit</a><form method="POST" action="{{ route('account.addresses.destroy', $address) }}" x-data @submit="confirm('Remove this address?') || $event.preventDefault()">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-rose-700">Remove</button></form></div>
            </article>
        @empty
            <x-empty-state class="sm:col-span-2" title="No saved addresses" description="Save an address to check out faster." :action-url="route('account.addresses.create')" action-text="Add address" />
        @endforelse
    </div>
</x-account-layout>
