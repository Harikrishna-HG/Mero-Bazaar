<x-admin-layout title="Dashboard">
    <div class="mb-5 flex flex-wrap gap-2">
        <a href="{{ route('admin.products.create') }}" class="btn-primary btn-sm">Add product</a>
        <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="btn-outline btn-sm">Review pending orders</a>
        <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="btn-outline btn-sm">Moderate reviews</a>
        <a href="{{ route('admin.coupons.create') }}" class="btn-outline btn-sm">Create coupon</a>
    </div>

    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
        @foreach ($cards as [$label, $value, $routeName, $query])
            <div class="card relative p-4 hover:border-brand-300"><dt class="text-sm text-slate-600"><a href="{{ route($routeName, $query) }}" class="after:absolute after:inset-0">{{ $label }}</a></dt><dd class="mt-1 text-xl font-bold text-slate-900">{{ $value }}</dd></div>
        @endforeach
    </dl>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <x-admin.chart title="Verified payments, last 30 days (NPR)" unit="Payments" :points="$daily->map(fn ($p) => ['label' => $p['label'], 'value' => intdiv($p['revenue'], 100), 'display' => money($p['revenue'])])" />
        <x-admin.chart title="Orders per month, last 12 months" type="bar" color="#059669" unit="Orders" :points="$monthly->map(fn ($p) => ['label' => $p['label'], 'value' => $p['orders'], 'display' => $p['orders'].' '.Str::plural('order', $p['orders'])])" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="card">
            <div class="card-header"><h2 class="font-bold">Recent orders</h2><a href="{{ route('admin.orders.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a></div>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($recentOrders as $order)<li><a href="{{ route('admin.orders.show', $order) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50"><span class="min-w-0"><span class="block font-semibold">{{ $order->order_number }}</span><span class="block truncate text-xs text-slate-500">{{ $order->customer_name }}</span></span><span class="flex shrink-0 items-center gap-3"><x-status-badge :status="$order->status" /><strong>{{ money($order->total_amount) }}</strong></span></a></li>@empty<li class="px-5 py-8 text-center text-slate-600">No orders yet.</li>@endforelse
            </ul>
        </section>
        <section class="card">
            <div class="card-header"><h2 class="font-bold">Recent payments</h2><a href="{{ route('admin.payments.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a></div>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($recentPayments as $payment)<li><a href="{{ route('admin.payments.show', $payment) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50"><span class="min-w-0"><span class="block font-semibold">{{ $payment->order?->order_number }}</span><span class="text-xs text-slate-500">{{ $payment->gateway?->name }}</span></span><span class="flex shrink-0 items-center gap-3"><x-status-badge :status="$payment->status" /><strong>{{ money($payment->amount) }}</strong></span></a></li>@empty<li class="px-5 py-8 text-center text-slate-600">No payments yet.</li>@endforelse
            </ul>
        </section>
        <section class="card">
            <div class="card-header"><h2 class="font-bold">Low stock</h2><a href="{{ route('admin.inventory.index', ['status' => 'low']) }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a></div>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($lowStock as $product)<li><a href="{{ route('admin.inventory.show', $product) }}" class="flex justify-between gap-3 px-5 py-3 hover:bg-slate-50"><span class="truncate">{{ $product->name }}</span><strong class="shrink-0">{{ $product->stock_quantity }} left</strong></a></li>@empty<li class="px-5 py-8 text-center text-slate-600">Every product is above its stock threshold.</li>@endforelse
            </ul>
        </section>
        <section class="card">
            <div class="card-header"><h2 class="font-bold">Best sellers, last 30 days</h2><a href="{{ route('admin.reports.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Reports</a></div>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($bestSellers as $row)<li class="flex justify-between gap-3 px-5 py-3"><span class="truncate">{{ $row->product_name }}</span><span class="shrink-0 text-slate-600">{{ $row->units }} sold</span></li>@empty<li class="px-5 py-8 text-center text-slate-600">No sales in the last 30 days.</li>@endforelse
            </ul>
        </section>
        <section class="card xl:col-span-2">
            <div class="card-header"><h2 class="font-bold">New customers</h2><a href="{{ route('admin.customers.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a></div>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($recentCustomers as $customer)<li><a href="{{ route('admin.customers.show', $customer) }}" class="flex justify-between gap-3 px-5 py-3 hover:bg-slate-50"><span class="font-medium">{{ $customer->name }}</span><span class="truncate text-slate-600">{{ $customer->email }}</span></a></li>@empty<li class="px-5 py-8 text-center text-slate-600">No customers yet.</li>@endforelse
            </ul>
        </section>
    </div>
</x-admin-layout>
