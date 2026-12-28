<x-store-layout title="Order confirmation">
    <div class="container-page max-w-3xl pt-8">
        <div class="card p-6 sm:p-8">
            <h1 class="text-2xl font-extrabold text-slate-900">Thank you, {{ Str::before($order->customer_name, ' ') }}. We have your order.</h1>
            <p class="mt-2 text-slate-700">Order <strong>{{ $order->order_number }}</strong> was placed on {{ $order->created_at->format('d M Y, h:i A') }}. We will send updates to {{ $order->customer_email }}.</p>
            @if (! $order->isPaid() && $order->payment_method === 'cod' && $order->status !== 'cancelled')
                <p class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">Please keep <strong>{{ money($order->total_amount) }}</strong> ready for the delivery agent.</p>
            @elseif ($order->canRetryPayment())
                <p class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">Payment is not complete. <a href="{{ route('payment.show', $order->order_number) }}" class="font-semibold underline">Complete payment</a></p>
            @endif
            <div class="mt-6"><x-order-progress :order="$order" /></div>
            <h2 class="mt-8 font-bold">Items</h2>
            <x-order-items :order="$order" class="mt-2" />
            <x-order-totals :order="$order" class="mt-4 border-t border-slate-200 pt-4" />
            <h2 class="mt-6 font-bold">Delivering to</h2>
            <p class="mt-1 text-sm text-slate-700">{{ $order->customer_name }}, {{ $order->customer_phone }}<br>{{ $order->addressSummary() }}</p>
            <div class="mt-8 flex flex-wrap gap-3"><a href="{{ route('account.orders.show', $order) }}" class="btn-primary">View order</a><a href="{{ route('shop.index') }}" class="btn-outline">Continue shopping</a></div>
        </div>
    </div>
</x-store-layout>
