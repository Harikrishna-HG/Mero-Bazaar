@props(['order'])

<ul {{ $attributes->class('divide-y divide-slate-100') }}>
    @foreach ($order->items as $item)
        <li class="flex gap-4 py-3 text-sm">
            <img src="{{ $item->imageUrl() }}" alt="" width="56" height="56" loading="lazy" class="h-14 w-14 rounded-lg object-cover">
            <div class="min-w-0 flex-1">
                <p class="font-semibold text-slate-900">{{ $item->product_name }}</p>
                <p class="text-slate-500">{{ $item->variant_name ? $item->variant_name.' · ' : '' }}{{ $item->quantity }} × {{ money($item->unit_price) }}</p>
                <p class="text-xs text-slate-500">SKU {{ $item->sku }}</p>
            </div>
            <span class="font-semibold">{{ money($item->total_price) }}</span>
        </li>
    @endforeach
</ul>
