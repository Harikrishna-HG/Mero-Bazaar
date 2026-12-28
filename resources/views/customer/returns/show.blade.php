<x-account-layout :title="'Return '.$return->return_number">
    <div class="flex items-center gap-3"><h1 class="text-xl font-extrabold">Return {{ $return->return_number }}</h1><x-status-badge :status="$return->status" /></div>
    <div class="card mt-5 space-y-4 p-5 text-sm">
        <p>For order <a href="{{ route('account.orders.show', $return->order) }}" class="font-semibold text-brand-700 hover:underline">{{ $return->order->order_number }}</a>, requested {{ $return->created_at->format('d M Y') }}.</p>
        <dl class="grid gap-3 sm:grid-cols-3"><div><dt class="text-slate-500">Reason</dt><dd class="font-medium">{{ $return->reason }}</dd></div><div><dt class="text-slate-500">Resolution</dt><dd class="font-medium">{{ ucfirst($return->resolution) }}</dd></div><div><dt class="text-slate-500">Refund value</dt><dd class="font-medium">{{ money((int) $return->refund_amount) }}</dd></div></dl>
        @if ($return->description)<p class="whitespace-pre-line text-slate-700">{{ $return->description }}</p>@endif
        <ul class="list-disc pl-5">@foreach ($return->items ?? [] as $line)<li>{{ $return->order->items->firstWhere('id', $line['order_item_id'] ?? 0)?->product_name ?? 'Item' }} × {{ $line['quantity'] ?? 1 }}</li>@endforeach</ul>
    </div>
</x-account-layout>
