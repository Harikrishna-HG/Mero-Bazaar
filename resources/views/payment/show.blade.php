@php
    use Illuminate\Support\Facades\Route;

    $reservedUntil = $order->reserved_until;
    $isExpired = $reservedUntil && $reservedUntil->isPast();
    $canPay = ! $order->isPaid() && $order->status !== 'cancelled';
@endphp

<x-store-layout :title="'Complete Payment - '.$order->order_number">
    <div class="container-page pt-8">
        <div class="mx-auto max-w-4xl">
            <nav class="mb-4 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ url('/') }}" class="hover:text-brand-700">Home</a>
                <span class="mx-2">/</span>
                <span class="font-medium text-slate-700">Payment for {{ $order->order_number }}</span>
            </nav>

            <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-brand-900 px-6 py-5 text-white">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-200">Order {{ $order->order_number }}</p>
                    <h1 class="mt-1 text-2xl font-extrabold">Complete Your Payment</h1>
                    <p class="mt-1 text-sm text-brand-100">Total payable: <strong class="text-white">{{ money((int) $order->total_amount) }}</strong></p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-status-badge :status="$order->status" :label="$order->statusLabel()" />
                    <x-status-badge :status="$order->payment_status" :label="$order->paymentStatusLabel()" />
                </div>
            </div>

            @if ($order->isPaid())
                <div class="card mb-6 border-emerald-200 bg-emerald-50 p-6 text-center" role="status">
                    <h2 class="text-xl font-bold text-emerald-900">This order is already paid</h2>
                    <p class="mt-2 text-sm text-emerald-800">Your payment has been verified. Thank you for shopping with Mero Bazaar!</p>
                    <div class="mt-5 flex flex-wrap justify-center gap-3">
                        <a href="{{ route('payment.success', $order->order_number) }}" class="btn-primary">View Payment Receipt</a>
                        @if (Route::has('account.orders.show') && auth()->id() === (int) $order->user_id)
                            <a href="{{ route('account.orders.show', $order) }}" class="btn-outline">View Order</a>
                        @endif
                    </div>
                </div>
            @elseif ($order->status === 'cancelled')
                <div class="card mb-6 border-rose-200 bg-rose-50 p-6 text-center" role="alert">
                    <h2 class="text-xl font-bold text-rose-900">This order has been cancelled</h2>
                    <p class="mt-2 text-sm text-rose-800">Stock reserved for this order was released{{ $order->cancellation_reason ? ': '.$order->cancellation_reason : '.' }}</p>
                    <div class="mt-5">
                        <a href="{{ url('/') }}" class="btn-primary">Continue Shopping</a>
                    </div>
                </div>
            @else
                @if ($order->payment_method !== 'cod' && $reservedUntil)
                    <div class="mb-6 rounded-xl border px-4 py-3 text-sm {{ $isExpired ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-amber-200 bg-amber-50 text-amber-900' }}" role="status">
                        @if ($isExpired)
                            <strong>Stock reservation expired.</strong> Your reserved stock may have been released. If you already paid, use "Check Payment Status" below - never pay twice.
                        @else
                            <strong>Stock reserved until {{ $reservedUntil->timezone('Asia/Kathmandu')->format('d M Y, h:i A') }} (NPT).</strong>
                            Please complete your payment before the reservation expires, or switch to Cash on Delivery.
                        @endif
                    </div>
                @endif

                <div class="grid gap-6 lg:grid-cols-3">
                    <div class="space-y-4 lg:col-span-2">
                        <h2 class="text-lg font-bold text-slate-900">Choose a Payment Method</h2>

                        @if ($availableGateways->isEmpty())
                            <div class="card p-5 text-sm text-slate-700">
                                <p class="font-semibold">Online payment gateways are not currently available.</p>
                                <p class="mt-1 text-slate-600">Please try again later or contact our support team to arrange payment.</p>
                            </div>
                        @endif

                        @foreach ($availableGateways as $gateway)
                            @php
                                $code = $gateway->code;
                                $isKhaltiBelowMin = $code === 'khalti' && (int) $order->total_amount < 1000;
                                $accent = match ($code) {
                                    'esewa' => 'border-emerald-200 hover:border-emerald-400',
                                    'khalti' => 'border-purple-200 hover:border-purple-400',
                                    default => 'border-amber-200 hover:border-amber-400',
                                };
                            @endphp
                            <div class="card border-2 p-5 transition {{ $accent }}">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-lg font-bold text-slate-900">{{ $gateway->name }}</h3>
                                            @if ($code === 'cod')
                                                <span class="badge bg-amber-100 text-amber-800">No prepayment</span>
                                            @elseif ($gateway->is_sandbox)
                                                <span class="badge bg-blue-100 text-blue-800">Sandbox</span>
                                            @else
                                                <span class="badge bg-emerald-100 text-emerald-800">Secure</span>
                                            @endif
                                        </div>
                                        <p class="mt-1 text-sm text-slate-600">
                                            {{ $gateway->description ?: match ($code) {
                                                'esewa' => 'Pay securely via eSewa ePay (verified server-to-server before confirmation).',
                                                'khalti' => 'Pay using your Khalti digital wallet (verified via Khalti lookup API).',
                                                default => 'Pay in cash to our delivery partner when your order arrives.',
                                            } }}
                                        </p>
                                    </div>
                                    <form method="POST" action="{{ route('payment.initiate', $order->order_number) }}">
                                        @csrf
                                        <input type="hidden" name="payment_method" value="{{ $code }}">
                                        <button type="submit" class="{{ $code === 'esewa' ? 'btn-success' : ($code === 'khalti' ? 'btn-primary' : 'btn-secondary') }}" @disabled($isKhaltiBelowMin)>
                                            @if ($code === 'cod')
                                                Confirm Cash on Delivery
                                            @else
                                                Pay {{ money((int) $order->total_amount, false) }} with {{ $gateway->name }}
                                            @endif
                                        </button>
                                    </form>
                                </div>
                                @if ($isKhaltiBelowMin)
                                    <p class="mt-3 text-xs font-medium text-rose-600">Khalti requires a minimum amount of Rs. 10.00. Please choose eSewa or Cash on Delivery.</p>
                                @endif
                            </div>
                        @endforeach

                        @if ($latestTransaction)
                            <div class="card p-5">
                                <h3 class="text-sm font-bold text-slate-900">Latest Payment Attempt</h3>
                                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt class="text-xs text-slate-500">Reference</dt>
                                        <dd class="font-mono text-xs font-semibold text-slate-800">{{ $latestTransaction->transaction_uuid }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-slate-500">Attempt Status</dt>
                                        <dd><x-status-badge :status="$latestTransaction->status" :label="$latestTransaction->statusLabel()" /></dd>
                                    </div>
                                    @if ($latestTransaction->pidx)
                                        <div>
                                            <dt class="text-xs text-slate-500">Khalti pidx</dt>
                                            <dd class="font-mono text-xs">{{ $latestTransaction->pidx }}</dd>
                                        </div>
                                    @endif
                                    @if ($latestTransaction->failure_reason)
                                        <div class="sm:col-span-2">
                                            <dt class="text-xs text-slate-500">Note</dt>
                                            <dd class="text-xs text-rose-700">{{ $latestTransaction->failure_reason }}</dd>
                                        </div>
                                    @endif
                                </dl>
                                <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                                    <form method="POST" action="{{ route('payment.refresh', $order->order_number) }}">
                                        @csrf
                                        <button type="submit" class="btn-outline btn-sm">Check Payment Status</button>
                                    </form>
                                    @if (in_array($latestTransaction->status, ['pending', 'initiated'], true) && $latestTransaction->transaction_uuid)
                                        <form method="POST" action="{{ route('payment.cancel', $latestTransaction->transaction_uuid) }}">
                                            @csrf
                                            <button type="submit" class="btn-ghost btn-sm text-rose-600">Cancel This Attempt</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>

                    <aside class="card h-fit p-5 lg:sticky lg:top-28">
                        <h2 class="text-base font-bold text-slate-900">Order Summary</h2>
                        <ul class="mt-4 divide-y divide-slate-100">
                            @foreach ($order->items as $item)
                                <li class="flex justify-between gap-3 py-2.5 text-xs">
                                    <span class="text-slate-700">
                                        {{ $item->product_name }}
                                        @if ($item->variant_name)<span class="block text-slate-500">{{ $item->variant_name }}</span>@endif
                                        <span class="text-slate-400"> x {{ (int) $item->quantity }}</span>
                                    </span>
                                    <span class="font-semibold text-slate-900">{{ money((int) $item->total_price) }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <dl class="mt-4 space-y-2 border-t border-slate-200 pt-4 text-sm">
                            <div class="flex justify-between"><dt class="text-slate-600">Subtotal</dt><dd>{{ money((int) $order->subtotal) }}</dd></div>
                            @if ((int) $order->discount_amount > 0)
                                <div class="flex justify-between text-emerald-700"><dt>Discount</dt><dd>-{{ money((int) $order->discount_amount) }}</dd></div>
                            @endif
                            <div class="flex justify-between"><dt class="text-slate-600">Shipping</dt><dd>{{ (int) $order->shipping_amount > 0 ? money((int) $order->shipping_amount) : 'Free' }}</dd></div>
                            @if ((int) $order->tax_amount > 0)
                                <div class="flex justify-between"><dt class="text-slate-600">Tax</dt><dd>{{ money((int) $order->tax_amount) }}</dd></div>
                            @endif
                            <div class="flex justify-between border-t border-slate-100 pt-3 text-base font-bold text-slate-900">
                                <dt>Total</dt><dd>{{ money((int) $order->total_amount) }}</dd>
                            </div>
                        </dl>
                        <p class="mt-4 text-xs leading-relaxed text-slate-500">
                            Payments are confirmed only after direct verification with eSewa or Khalti servers. Never pay twice for the same order.
                        </p>
                    </aside>
                </div>
            @endif
        </div>
    </div>
</x-store-layout>
