<x-account-layout title="My account">
    <h1 class="text-xl font-extrabold">Namaste, {{ Str::before($user->name, ' ') }}</h1>
    @unless ($user->hasVerifiedEmail())
        <form method="POST" action="{{ route('verification.send') }}" class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            @csrf <span>Your e-mail address is not verified. Check your inbox for the link.</span><button class="font-semibold underline">Send it again</button>
        </form>
    @endunless
    <dl class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach (['Orders' => [$orderCount, 'account.orders.index'], 'In progress' => [$openOrderCount, 'account.orders.index'], 'Wishlist' => [$wishlistCount, 'wishlist.index'], 'Reviews' => [$reviewCount, 'account.reviews.index']] as $label => [$count, $routeName])
            <div class="card relative p-4 hover:border-brand-300"><dt class="text-sm text-slate-600"><a href="{{ route($routeName) }}" class="after:absolute after:inset-0">{{ $label }}</a></dt><dd class="mt-1 text-2xl font-bold">{{ $count }}</dd></div>
        @endforeach
    </dl>
    <section class="card mt-6">
        <div class="card-header"><h2 class="font-bold">Recent orders</h2><a href="{{ route('account.orders.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a></div>
        <ul class="divide-y divide-slate-100">
            @forelse ($recentOrders as $order)
                <li><a href="{{ route('account.orders.show', $order) }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-slate-50"><span><span class="block font-semibold">{{ $order->order_number }}</span><span class="text-xs text-slate-500">{{ $order->created_at->format('d M Y') }} · {{ $order->items_count }} {{ Str::plural('item', $order->items_count) }}</span></span><span class="flex items-center gap-3"><x-status-badge :status="$order->status" :label="$order->statusLabel()" /><strong>{{ money($order->total_amount) }}</strong></span></a></li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-600">You have not placed an order yet. <a href="{{ route('shop.index') }}" class="font-semibold text-brand-700 hover:underline">Browse products</a></li>
            @endforelse
        </ul>
    </section>
    <section class="card mt-6 p-5">
        <div class="flex justify-between"><h2 class="font-bold">Default address</h2><a href="{{ route('account.addresses.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Manage</a></div>
        <p class="mt-2 text-sm text-slate-700">{{ $address ? $address->full_name.', '.$address->formatted() : 'No address saved yet.' }}</p>
    </section>
</x-account-layout>
