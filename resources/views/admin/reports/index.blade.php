<x-admin-layout title="Reports">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div><label for="from" class="label">From</label><input id="from" type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="!w-auto"></div>
            <div><label for="to" class="label">To</label><input id="to" type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="!w-auto"></div>
            <button class="btn-secondary">Show</button>
        </form>
        <a href="{{ route('admin.reports.export', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}" class="btn-outline">Download CSV</a>
    </div>
    <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach (['Net revenue' => money($summary['net']), 'Verified payments' => money($summary['gross']), 'Refunded' => money($summary['refunds']), 'Average order' => money($summary['average_order']), 'Orders' => $summary['orders'], 'Cancelled orders' => $summary['cancelled'], 'New customers' => $summary['customers']] as $label => $value)
            <div class="card p-4"><dt class="text-sm text-slate-600">{{ $label }}</dt><dd class="mt-1 text-xl font-bold">{{ $value }}</dd></div>
        @endforeach
    </dl>
    <p class="mt-3 text-xs text-slate-500">Revenue counts gateway-verified payments and cash that was collected. Unpaid orders are not included.</p>
    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <x-admin.chart title="Verified payments (NPR)" unit="Payments" :points="$series->map(fn ($p) => ['label' => $p['label'], 'value' => intdiv($p['revenue'], 100), 'display' => money($p['revenue'])])" />
        <x-admin.chart title="Orders placed" type="bar" color="#059669" unit="Orders" :points="$series->map(fn ($p) => ['label' => $p['label'], 'value' => $p['orders'], 'display' => $p['orders'].' '.Str::plural('order', $p['orders'])])" />
    </div>
    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        @foreach ([
            ['Best-selling products', ['Product', 'Units', 'Sales'], $bestSellers->map(fn ($r) => [$r->product_name, $r->units, money((int) $r->revenue)])],
            ['Sales by category', ['Category', 'Units', 'Sales'], $categories->map(fn ($r) => [$r->name, $r->units, money((int) $r->revenue)])],
            ['Payments by method', ['Method', 'Payments', 'Amount'], $methods->map(fn ($r) => [$r->gateway?->name, $r->payments, money((int) $r->total)])],
            ['Orders by status', ['Status', 'Orders'], $statuses->map(fn ($total, $status) => [ucfirst($status), $total])->values()],
        ] as [$heading, $columns, $rows])
            <section class="card overflow-hidden">
                <h2 class="card-header font-bold">{{ $heading }}</h2>
                <div class="overflow-x-auto"><table class="w-full text-sm"><thead><tr>@foreach ($columns as $i => $column)<th scope="col" @class(['px-5 py-2 font-medium text-slate-600', 'text-left' => $i === 0, 'text-right' => $i > 0])>{{ $column }}</th>@endforeach</tr></thead><tbody>
                    @forelse ($rows as $row)<tr class="border-t border-slate-100">@foreach ($row as $i => $cell)<td @class(['px-5 py-2.5', 'text-right tabular-nums' => $i > 0])>{{ $cell }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($columns) }}" class="px-5 py-8 text-center text-slate-600">No data in this period.</td></tr>@endforelse
                </tbody></table></div>
            </section>
        @endforeach
    </div>
</x-admin-layout>
