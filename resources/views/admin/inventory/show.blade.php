<x-admin-layout :title="'Stock: '.$product->name">
    <div class="grid gap-6 xl:grid-cols-2">
        <x-admin.panel title="Adjust stock">
            <form method="POST" action="{{ route('admin.inventory.adjust', $product) }}" class="grid gap-4 sm:grid-cols-2">
                @csrf
                @if ($product->has_variants)<div class="sm:col-span-2"><x-form.select name="product_variant_id" label="Variant" :options="$product->variants->mapWithKeys(fn ($v) => [$v->id => $v->name.' ('.$v->stock_quantity.' in stock)'])" placeholder="Choose a variant" required /></div>@endif
                <x-form.select name="type" label="Type" :options="['restock' => 'New stock received', 'adjustment' => 'Damage, loss or found', 'correction' => 'Count correction']" required />
                <x-form.input name="quantity" label="Change in units" type="number" required help="Use a minus sign to remove stock, for example -2" />
                <x-form.input name="reason" label="Reason" required maxlength="190" />
                <x-form.input name="reference" label="Reference (optional)" maxlength="100" help="Invoice or delivery note number" />
                <div><button class="btn-primary">Save adjustment</button></div>
            </form>
        </x-admin.panel>
        <x-admin.panel title="Current stock">
            <p class="text-3xl font-bold tabular-nums">{{ $product->stock_quantity }} <span class="text-base font-medium text-slate-600">units</span></p>
            @if ($product->has_variants)<ul class="divide-y divide-slate-100 text-sm">@foreach ($product->variants as $variant)<li class="flex justify-between py-2"><span>{{ $variant->name }} @unless ($variant->is_active)<span class="text-slate-500">(inactive)</span>@endunless</span><span class="tabular-nums">{{ $variant->stock_quantity }} (alert at {{ $variant->low_stock_threshold }})</span></li>@endforeach</ul>@else<p class="text-sm text-slate-600">Alert at {{ $product->low_stock_threshold }} units.</p>@endif
        </x-admin.panel>
    </div>
    <h2 class="mb-3 mt-6 font-bold">History</h2>
    <x-admin.movements :movements="$movements" />
</x-admin-layout>
