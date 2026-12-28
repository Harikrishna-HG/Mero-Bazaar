<x-store-layout :title="'Payment Pending Verification - '.$order->order_number">
    <div class="container-page pt-10">
        <div class="mx-auto max-w-xl">
            <div class="card p-8 text-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h1 class="mt-5 text-2xl font-extrabold text-slate-900">Payment Verification Pending</h1>
                <p class="mt-2 text-sm text-slate-600">Order <strong>{{ $order->order_number }}</strong> &middot; <strong>{{ money((int) $order->total_amount) }}</strong></p>

                <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-left text-xs leading-relaxed text-amber-900">
                    <p class="font-bold">Please do not make a second payment yet.</p>
                    <p class="mt-1">Our server is confirming your transaction with the payment provider, or a team member is reviewing a flagged payment. Stock for this order is held while we confirm. Refresh status below or check back shortly.</p>
                </div>

                <dl class="mt-6 grid gap-3 rounded-xl bg-slate-50 p-4 text-left text-xs sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">Order Status</dt>
                        <dd class="mt-1"><x-status-badge :status="$order->status" :label="$order->statusLabel()" /></dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Payment Status</dt>
                        <dd class="mt-1"><x-status-badge :status="$order->payment_status" :label="$order->paymentStatusLabel()" /></dd>
                    </div>
                </dl>

                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    @if (! $order->isPaid() && $order->status !== 'cancelled')
                        <form method="POST" action="{{ route('payment.refresh', $order->order_number) }}">
                            @csrf
                            <button type="submit" class="btn-primary">Refresh Payment Status</button>
                        </form>
                        <a href="{{ route('payment.show', $order->order_number) }}" class="btn-outline">Payment Options</a>
                    @endif
                    <a href="{{ url('/') }}" class="btn-outline">Go to Homepage</a>
                </div>
            </div>
        </div>
    </div>
</x-store-layout>
