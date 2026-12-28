<x-admin-layout :title="'Return '.$return->return_number">
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <x-admin.panel title="Request">
            <x-status-badge :status="$return->status" />
            <x-admin.details :items="['Order' => $return->order->order_number, 'Customer' => $return->user?->name, 'Reason' => $return->reason, 'Wants' => ucfirst($return->resolution), 'Item value' => money((int) $return->refund_amount), 'Requested' => $return->created_at->format('d M Y, h:i A'), 'Reviewed by' => $return->reviewer?->name]" />
            <ul class="divide-y divide-slate-100 text-sm">@foreach ($return->items ?? [] as $line)<li class="flex justify-between py-2"><span>{{ $return->order->items->firstWhere('id', $line['order_item_id'] ?? 0)?->product_name ?? 'Item' }}</span><span>× {{ $line['quantity'] ?? 1 }}</span></li>@endforeach</ul>
            @if ($return->description)<p class="whitespace-pre-line text-sm text-slate-700">{{ $return->description }}</p>@endif
            @if ($return->admin_notes)<p class="whitespace-pre-line rounded-lg bg-slate-50 p-3 text-sm"><strong>Notes:</strong> {{ $return->admin_notes }}</p>@endif
            <a href="{{ route('admin.orders.show', $return->order) }}" class="btn-outline btn-sm">Open order</a>
        </x-admin.panel>
        <x-admin.panel title="Process">
            @if ($actions === [])<p class="text-sm text-slate-600">This return is closed.</p>@else
                <form method="POST" action="{{ route('admin.returns.update', $return) }}" class="space-y-4">
                    @csrf @method('PATCH')
                    @if (isset($actions['refund']))
                        <x-form.input name="refund_amount" label="Refund amount (Rs.)" inputmode="decimal" :value="money_input((int) $return->refund_amount)" required />
                        <x-form.input name="notes" label="Refund reference" required maxlength="190" help="Merchant portal reference or cash receipt number. Send the money first, then record it here. For a Khalti API refund, use Refund on the order page." />
                    @else
                        <x-form.textarea name="notes" label="Notes" rows="3" maxlength="500" help="Required when rejecting." />
                    @endif
                    <div class="flex flex-wrap gap-2">@foreach ($actions as $value => $label)<button name="action" value="{{ $value }}" class="{{ $loop->first ? 'btn-primary' : 'btn-outline' }}">{{ $label }}</button>@endforeach</div>
                    @if (isset($actions['receive']))<p class="text-xs text-slate-500">Marking items received puts them back in stock.</p>@endif
                </form>
            @endif
        </x-admin.panel>
    </div>
</x-admin-layout>
