<x-store-layout :title="'Payment Not Completed - '.$order->order_number">
    <div class="container-page pt-10">
        <div class="mx-auto max-w-xl">
            <div class="card p-8 text-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </div>
                <h1 class="mt-5 text-2xl font-extrabold text-slate-900">Payment Not Completed</h1>
                <p class="mt-2 text-sm text-slate-600">Order <strong>{{ $order->order_number }}</strong> ({{ money((int) $order->total_amount) }}) has not been marked as paid.</p>

                <div class="mt-6 rounded-xl bg-slate-50 p-4 text-left text-sm text-slate-700">
                    <p class="font-semibold text-slate-900">What happens next?</p>
                    <ul class="mt-2 list-inside list-disc space-y-1.5 text-xs leading-relaxed text-slate-600">
                        <li>If you were charged on your wallet but see this message, do not pay again immediately.</li>
                        <li>Use "Check Payment Status" on the payment page so our server can query eSewa or Khalti directly.</li>
                        @if ($order->stock_reserved && $order->reserved_until)
                            <li>Your items remain reserved until <strong>{{ $order->reserved_until->timezone('Asia/Kathmandu')->format('h:i A') }} NPT</strong> so you can retry or switch to Cash on Delivery.</li>
                        @endif
                        <li>Unverified payment attempts never mark an order paid.</li>
                    </ul>
                </div>

                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    @if ($order->status !== 'cancelled' && ! $order->isPaid())
                        <a href="{{ route('payment.show', $order->order_number) }}" class="btn-primary">Retry Payment / Check Status</a>
                    @endif
                    @if (Route::has('contact'))
                        <a href="{{ route('contact') }}" class="btn-outline">Contact Support</a>
                    @endif
                    <a href="{{ url('/') }}" class="btn-outline">Back to Home</a>
                </div>
            </div>
        </div>
    </div>
</x-store-layout>
