<x-store-layout title="Track your order" meta-description="Check the delivery status of your Mero Bazaar order.">
    <div class="container-page max-w-3xl pt-8">
        <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Track your order</h1>
        <form method="POST" action="{{ route('order-tracking.show') }}" class="card mt-5 grid items-end gap-4 p-5 sm:grid-cols-[1fr_1fr_auto]">
            @csrf
            <x-form.input name="order_number" label="Order number" :value="request('order_number')" required maxlength="40" />
            <x-form.input name="contact" label="E-mail or phone on the order" :value="request('contact')" required maxlength="190" />
            <button class="btn-primary">Track</button>
        </form>
        @if ($order)
            <section class="card mt-6 space-y-6 p-5" aria-label="Order status">
                <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-lg font-bold">Order {{ $order->order_number }}</h2><x-status-badge :status="$order->status" :label="$order->statusLabel()" /></div>
                <x-order-progress :order="$order" />
                <x-shipment-details :shipment="$order->shipment" />
                <x-order-timeline :order="$order" />
            </section>
        @elseif ($searched)
            <p class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">No order matches those details. Check the order number in your confirmation e-mail and use the same e-mail or phone.</p>
        @endif
    </div>
</x-store-layout>
