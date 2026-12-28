<x-account-layout title="My returns">
    <h1 class="text-xl font-extrabold">My returns</h1>
    <div class="mt-5 space-y-3">
        @forelse ($returns as $return)
            <a href="{{ route('account.returns.show', $return) }}" class="card flex flex-wrap items-center justify-between gap-3 p-4 text-sm hover:border-brand-300"><span><strong class="block">{{ $return->return_number }}</strong><span class="text-slate-600">Order {{ $return->order?->order_number }} · {{ $return->reason }}</span></span><x-status-badge :status="$return->status" /></a>
        @empty
            <x-empty-state title="No return requests" description="You can request a return from a delivered order." :action-url="route('account.orders.index')" action-text="View my orders" />
        @endforelse
    </div>
    <div class="mt-6">{{ $returns->links() }}</div>
</x-account-layout>
