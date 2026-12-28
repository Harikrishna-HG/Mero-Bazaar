@php
    use Illuminate\Support\Facades\Route;

    $paidTransaction = $order->paymentTransactions
        ->whereIn('status', ['paid', 'refunded'])
        ->sortByDesc('id')
        ->first();
@endphp

<x-store-layout :title="'Payment Successful - '.$order->order_number">
    <div class="container-page pt-10">
        <div class="mx-auto max-w-2xl">
            <div class="card overflow-hidden text-center">
                <div class="bg-emerald-600 px-6 py-8 text-white">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white/20 ring-4 ring-white/20">
                        <svg class="h-9 w-9" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                        </svg>
                    </div>
                    <h1 class="mt-4 text-2xl font-extrabold">{{ $order->payment_status === 'paid' || $order->payment_status === 'partially_refunded' ? 'Payment Verified Successfully!' : 'Order Confirmed!' }}</h1>
                    <p class="mt-1 text-sm text-emerald-100">Thank you, {{ $order->customer_name }}. Your order <strong>{{ $order->order_number }}</strong> is confirmed.</p>
                </div>

                <div class="p-6 text-left sm:p-8">
                    <dl class="grid gap-4 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-slate-500">Order Number</dt>
                            <dd class="font-bold text-slate-900">{{ $order->order_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Amount</dt>
                            <dd class="font-bold text-slate-900">{{ money((int) $order->total_amount) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Payment Method</dt>
                            <dd class="font-medium uppercase text-slate-800">{{ strtoupper((string) ($paidTransaction?->gateway?->code ?: $order->payment_method)) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Payment Status</dt>
                            <dd><x-status-badge :status="$order->payment_status" :label="$order->paymentStatusLabel()" /></dd>
                        </div>
                        @if ($paidTransaction?->gateway_transaction_id)
                            <div>
                                <dt class="text-xs text-slate-500">Gateway Reference</dt>
                                <dd class="font-mono text-xs text-slate-800">{{ $paidTransaction->gateway_transaction_id }}</dd>
                            </div>
                        @endif
                        @if ($order->paid_at)
                            <div>
                                <dt class="text-xs text-slate-500">Paid At</dt>
                                <dd class="text-xs text-slate-700">{{ $order->paid_at->timezone('Asia/Kathmandu')->format('d M Y, h:i A') }} NPT</dd>
                            </div>
                        @endif
                        @if ($order->payment_method === 'cod' && $order->payment_status === 'pending')
                            <div class="sm:col-span-2 rounded-lg bg-amber-50 p-3 text-xs text-amber-900">
                                You chose Cash on Delivery. Please keep <strong>{{ money((int) $order->total_amount) }}</strong> ready when your order is delivered.
                            </div>
                        @endif
                    </dl>

                    <h2 class="mt-6 text-sm font-bold uppercase tracking-wide text-slate-600">Items Ordered</h2>
                    <ul class="mt-2 divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            <li class="flex items-center justify-between py-3 text-sm">
                                <div>
                                    <p class="font-medium text-slate-900">{{ $item->product_name }}</p>
                                    @if ($item->variant_name)<p class="text-xs text-slate-500">{{ $item->variant_name }}</p>@endif
                                    <p class="text-xs text-slate-500">Qty: {{ (int) $item->quantity }} &times; {{ money((int) $item->unit_price) }}</p>
                                </div>
                                <span class="font-semibold text-slate-800">{{ money((int) $item->total_price) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-4 rounded-xl bg-slate-50 p-4 text-xs text-slate-600">
                        <p class="font-semibold text-slate-800">Delivering to</p>
                        <p class="mt-1">{{ $order->customer_name }} &middot; {{ $order->customer_phone }}</p>
                        <p class="mt-0.5">{{ $order->addressSummary() }}</p>
                    </div>

                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        @if (Route::has('account.orders.show') && auth()->id() === (int) $order->user_id)
                            <a href="{{ route('account.orders.show', $order) }}" class="btn-primary">View My Order</a>
                        @endif
                        @if (Route::has('order-tracking'))
                            <a href="{{ route('order-tracking') }}" class="btn-outline">Track Order</a>
                        @endif
                        <a href="{{ url('/') }}" class="btn-outline">Continue Shopping</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-store-layout>
