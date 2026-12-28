<x-store-layout title="Shopping cart">
    <div class="container-page pt-6">
        <x-breadcrumbs :items="['Shopping cart' => null]" />
        <h1 class="mt-4 text-2xl font-extrabold tracking-tight sm:text-3xl">Shopping cart</h1>

        @if ($items->isEmpty())
            <x-empty-state class="mt-6" title="Your cart is empty" description="Products you add will appear here." :action-url="route('shop.index')" action-text="Start shopping" />
        @else
            <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                <div>
                    <ul class="card divide-y divide-slate-100">
                        @foreach ($items as $item)
                            <li class="flex gap-4 p-4">
                                <a href="{{ $item->product->url() }}" class="shrink-0"><img src="{{ $item->product->imageUrl() }}" alt="" width="96" height="96" class="h-20 w-20 rounded-lg object-cover sm:h-24 sm:w-24"></a>
                                <div class="min-w-0 flex-1">
                                    <div class="flex justify-between gap-4">
                                        <div>
                                            <a href="{{ $item->product->url() }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $item->product->name }}</a>
                                            @if ($item->variant)<p class="text-sm text-slate-600">{{ $item->variant->name }}</p>@endif
                                            <p class="mt-0.5 text-sm text-slate-500">{{ money($item->unitPrice()) }} each</p>
                                        </div>
                                        <p class="shrink-0 font-bold">{{ money($item->lineTotal()) }}</p>
                                    </div>
                                    @if ($item->availableStock() < $item->quantity)
                                        <p class="mt-1 text-sm font-medium text-rose-700" role="alert">{{ $item->availableStock() > 0 ? 'Only '.$item->availableStock().' left. Please reduce the quantity.' : 'No longer in stock. Please remove this item.' }}</p>
                                    @endif
                                    <div class="mt-3 flex flex-wrap items-center gap-3">
                                        <form method="POST" action="{{ route('cart.update', $item->id) }}" class="flex items-center gap-2">
                                            @csrf @method('PATCH')
                                            <label for="qty-{{ $item->id }}" class="sr-only">Quantity of {{ $item->product->name }}</label>
                                            <input id="qty-{{ $item->id }}" type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ max(1, min(99, $item->availableStock())) }}" class="!w-20">
                                            <button class="btn-outline btn-sm">Update</button>
                                        </form>
                                        <form method="POST" action="{{ route('cart.destroy', $item->id) }}">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-rose-700">Remove<span class="sr-only"> {{ $item->product->name }}</span></button></form>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-4 flex justify-between">
                        <a href="{{ route('shop.index') }}" class="btn-ghost -ml-3">Continue shopping</a>
                        <form method="POST" action="{{ route('cart.clear') }}" x-data @submit="confirm('Remove every item from your cart?') || $event.preventDefault()">@csrf @method('DELETE')<button class="btn-ghost text-rose-700">Clear cart</button></form>
                    </div>
                </div>

                <aside class="card h-fit space-y-5 p-5 lg:sticky lg:top-40" aria-label="Order summary">
                    <h2 class="text-lg font-bold">Order summary</h2>
                    <x-coupon-form :totals="$totals" />
                    <dl class="space-y-2 text-sm">
                        <x-cart-totals :totals="$totals" />
                        <div class="flex justify-between"><dt class="text-slate-600">Delivery{{ $shippingEstimate ? ' to '.$address->district : '' }}</dt><dd>{{ $shippingEstimate['amount_label'] ?? 'Calculated at checkout' }}</dd></div>
                        <div class="flex justify-between border-t border-slate-200 pt-3 text-base font-bold"><dt>{{ $shippingEstimate ? 'Estimated total' : 'Total before delivery' }}</dt><dd>{{ money($totals['total_before_shipping'] + ($shippingEstimate['amount'] ?? 0)) }}</dd></div>
                    </dl>
                    <a href="{{ route('checkout.index') }}" class="btn-primary btn-lg w-full">Proceed to checkout</a>
                    @guest<p class="text-center text-xs text-slate-500">You will be asked to log in. Your cart will be kept.</p>@endguest
                </aside>
            </div>
        @endif
    </div>
</x-store-layout>
