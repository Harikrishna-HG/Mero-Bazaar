@props(['movements', 'withProduct' => false])

<x-admin.table :headers="array_merge(['Date'], $withProduct ? ['Product'] : [], ['Type', 'Change', 'Before', 'After', 'Reason', 'By'])" :rows="$movements" empty="No stock movements">
    @foreach ($movements as $movement)
        <tr>
            <td class="table-td">{{ $movement->created_at->format('d M Y, h:i A') }}</td>
            @if ($withProduct)<td class="table-td"><a href="{{ route('admin.inventory.show', $movement->product_id) }}" class="font-medium hover:text-brand-700">{{ $movement->product?->name }}</a> <span class="text-slate-500">{{ $movement->variant?->name }}</span></td>@endif
            <td class="table-td">{{ ucfirst(str_replace('_', ' ', $movement->type)) }} @if (! $withProduct && $movement->variant)<span class="text-slate-500">({{ $movement->variant->name }})</span>@endif</td>
            <td class="table-td font-semibold tabular-nums">{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td>
            <td class="table-td tabular-nums">{{ $movement->stock_before }}</td>
            <td class="table-td tabular-nums">{{ $movement->stock_after }}</td>
            <td class="table-td">{{ $movement->reason }} @if ($movement->order)<a href="{{ route('admin.orders.show', $movement->order) }}" class="text-brand-700 hover:underline">{{ $movement->order->order_number }}</a>@endif</td>
            <td class="table-td">{{ $movement->user?->name ?? 'System' }}</td>
        </tr>
    @endforeach
</x-admin.table>
