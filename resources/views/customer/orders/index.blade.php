<x-account-layout title="My orders">
    <h1 class="text-xl font-extrabold">My orders</h1>
    <nav class="mt-4 flex gap-2 overflow-x-auto pb-1" aria-label="Filter orders by status">
        <a href="{{ route('account.orders.index') }}" @class(['badge px-3 py-1.5', 'bg-brand-700 text-white' => ! $currentStatus, 'bg-white ring-1 ring-slate-200' => $currentStatus])>All</a>
        @foreach ($statuses as $status)
            <a href="{{ route('account.orders.index', ['status' => $status->value]) }}" @class(['badge px-3 py-1.5', 'bg-brand-700 text-white' => $currentStatus === $status, 'bg-white ring-1 ring-slate-200' => $currentStatus !== $status])>{{ $status->label() }}</a>
        @endforeach
    </nav>
    <div class="mt-5 space-y-4">
        @forelse ($orders as $order)
            <article class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div><h2 class="font-bold">{{ $order->order_number }}</h2><p class="text-xs text-slate-500">Placed {{ $order->created_at->format('d M Y') }}</p></div>
                    <div class="flex flex-wrap gap-2"><x-status-badge :status="$order->status" :label="$order->statusLabel()" /><x-status-badge :status="$order->payment_status" :label="$order->paymentStatusLabel()" /></div>
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-2">@foreach ($order->items->take(4) as $item)<img src="{{ $item->imageUrl() }}" alt="{{ $item->product_name }}" width="48" height="48" class="h-12 w-12 rounded-lg object-cover">@endforeach @if ($order->items->count() > 4)<span class="text-xs text-slate-500">+{{ $order->items->count() - 4 }}</span>@endif</div>
                    <div class="flex items-center gap-4"><strong>{{ money($order->total_amount) }}</strong><a href="{{ route('account.orders.show', $order) }}" class="btn-outline btn-sm">View details</a></div>
                </div>
            </article>
        @empty
            <x-empty-state title="No orders here" description="Orders you place will be listed on this page." :action-url="route('shop.index')" action-text="Start shopping" />
        @endforelse
    </div>
    <div class="mt-6">{{ $orders->links() }}</div>
</x-account-layout>
