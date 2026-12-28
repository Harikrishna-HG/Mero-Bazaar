@php
    $config = [
        'url' => route('checkout.shipping-options'),
        'addresses' => $addresses->map->only(['id', 'province', 'district'])->values(),
        'addressId' => (string) old('address_id', session()->hasOldInput() ? '' : $addresses->first()?->id),
        'province' => old('province', ''),
        'district' => old('district', ''),
        'methodId' => old('shipping_method_id'),
    ];
@endphp

<x-store-layout title="Checkout">
    <div class="container-page pt-6" x-data="checkout(@js($config))">
        <x-breadcrumbs :items="['Shopping cart' => route('cart.index'), 'Checkout' => null]" />
        <h1 class="mt-4 text-2xl font-extrabold tracking-tight sm:text-3xl">Checkout</h1>

        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
            <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}" class="space-y-6" @submit="submitting ? $event.preventDefault() : submitting = true">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

                <section class="card p-5" aria-labelledby="address-heading">
                    <h2 id="address-heading" class="text-lg font-bold">1. Delivery address</h2>
                    <p class="mt-1 text-sm text-slate-600">Order updates go to <strong>{{ auth()->user()->email }}</strong>.</p>
                    @if ($addresses->isNotEmpty())
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            @foreach ($addresses as $address)
                                <label class="cursor-pointer rounded-xl border p-4 text-sm has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50">
                                    <span class="flex items-center gap-2 font-semibold"><input type="radio" name="address_id" value="{{ $address->id }}" x-model="addressId" class="text-brand-700 focus:ring-brand-600"> {{ $address->label }}</span>
                                    <span class="mt-1.5 block text-slate-700">{{ $address->full_name }}, {{ $address->phone }}</span>
                                    <span class="block text-slate-600">{{ $address->formatted() }}</span>
                                </label>
                            @endforeach
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-dashed border-slate-300 p-4 text-sm font-semibold has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50"><input type="radio" name="address_id" value="" x-model="addressId" class="text-brand-700 focus:ring-brand-600"> Use a new address</label>
                        </div>
                    @endif
                    <fieldset class="mt-5" x-show="! addressId" :disabled="!! addressId" @if ($config['addressId']) x-cloak @endif>
                        <legend class="sr-only">New address</legend>
                        <x-address-fields>
                            <x-form.select name="province" label="Province" :options="array_combine($provinces, $provinces)" placeholder="Select province" required x-model="province" />
                            <x-form.input name="district" label="District" required maxlength="80" x-model="district" x-on:change="loadOptions()" />
                        </x-address-fields>
                        <div class="mt-4"><x-form.checkbox name="save_address" label="Save this address for next time" :checked="true" /></div>
                    </fieldset>
                </section>

                <section class="card p-5" aria-labelledby="delivery-heading">
                    <h2 id="delivery-heading" class="text-lg font-bold">2. Delivery method</h2>
                    <div class="mt-4 space-y-3" aria-live="polite" :aria-busy="loading">
                        <p x-show="loading" class="text-sm text-slate-600">Checking delivery options…</p>
                        <p x-show="! loading && ! destination.province" class="text-sm text-slate-600">Enter your province to see delivery options.</p>
                        <p x-show="failed" x-cloak class="text-sm text-rose-700">Delivery options could not be loaded. <button type="button" class="font-semibold underline" @click="loadOptions()">Try again</button></p>
                        <p x-show="! loading && ! failed && destination.province && options.length === 0" x-cloak class="text-sm text-rose-700">We do not deliver to this address yet.</p>
                        <template x-for="option in options" :key="option.id">
                            <label x-show="! loading" class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 text-sm has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50">
                                <input type="radio" name="shipping_method_id" :value="option.id" x-model="methodId" class="mt-0.5 text-brand-700 focus:ring-brand-600" required>
                                <span class="flex-1"><span class="block font-semibold" x-text="option.name"></span><span class="block text-slate-600" x-text="option.estimate"></span></span>
                                <span class="font-semibold" x-text="option.amount_label"></span>
                            </label>
                        </template>
                    </div>
                    @error('shipping_method_id')<p class="form-error">{{ $message }}</p>@enderror
                </section>

                <section class="card p-5" aria-labelledby="payment-heading">
                    <h2 id="payment-heading" class="text-lg font-bold">3. Payment method</h2>
                    <div class="mt-4 space-y-3">
                        @forelse ($gateways as $gateway)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 text-sm has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50">
                                <input type="radio" name="payment_method" value="{{ $gateway->code }}" @checked(old('payment_method', $defaultGateway) === $gateway->code) class="mt-0.5 text-brand-700 focus:ring-brand-600" required>
                                <span><span class="font-semibold">{{ $gateway->name }}</span>@if ($gateway->is_sandbox && $gateway->code !== 'cod') <span class="badge bg-amber-100 text-amber-800">Test mode</span>@endif<span class="block text-slate-600">{{ $gateway->description }}</span></span>
                            </label>
                        @empty
                            <p class="text-sm text-rose-700">No payment method is available right now. Please contact us.</p>
                        @endforelse
                    </div>
                    @error('payment_method')<p class="form-error">{{ $message }}</p>@enderror
                    <div class="mt-5"><x-form.textarea name="notes" label="Order notes (optional)" rows="2" maxlength="500" /></div>
                </section>
            </form>

            <aside class="card h-fit space-y-5 p-5 lg:sticky lg:top-40" aria-label="Order summary">
                <h2 class="text-lg font-bold">Your order</h2>
                <ul class="max-h-64 space-y-3 overflow-y-auto text-sm">
                    @foreach ($items as $item)
                        <li class="flex gap-3">
                            <img src="{{ $item->product->imageUrl() }}" alt="" width="48" height="48" class="h-12 w-12 rounded-lg object-cover">
                            <span class="min-w-0 flex-1"><span class="block font-medium">{{ $item->product->name }}</span><span class="text-xs text-slate-500">{{ $item->variant ? $item->variant->name.' · ' : '' }}Qty {{ $item->quantity }}</span></span>
                            <span class="font-medium">{{ money($item->lineTotal()) }}</span>
                        </li>
                    @endforeach
                </ul>
                <x-coupon-form :totals="$totals" />
                <dl class="space-y-2 text-sm">
                    <x-cart-totals :totals="$totals" />
                    <div class="flex justify-between"><dt class="text-slate-600">Delivery</dt><dd x-text="selectedOption?.amount_label ?? '–'">–</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-3 text-lg font-bold"><dt>Total</dt><dd x-text="selectedOption?.total_label ?? @js(money($totals['total_before_shipping']))">{{ money($totals['total_before_shipping']) }}</dd></div>
                </dl>
                <button form="checkout-form" class="btn-primary btn-lg w-full" :disabled="submitting || loading || ! selectedOption" x-text="submitting ? 'Placing order…' : 'Place order'">Place order</button>
                <p class="text-xs text-slate-500">By placing this order you agree to our <a href="{{ route('terms') }}" class="underline">terms</a> and <a href="{{ route('return-policy') }}" class="underline">return policy</a>.</p>
            </aside>
        </div>
    </div>
</x-store-layout>
