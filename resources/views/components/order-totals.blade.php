@props(['order'])

<dl {{ $attributes->class('space-y-2 text-sm') }}>
    <div class="flex justify-between"><dt class="text-slate-600">Subtotal</dt><dd>{{ money($order->subtotal) }}</dd></div>
    @if ($order->discount_amount > 0)
        <div class="flex justify-between text-emerald-700"><dt>Discount ({{ $order->coupon_code }})</dt><dd>-{{ money($order->discount_amount) }}</dd></div>
    @endif
    @if ($order->tax_amount > 0)
        <div class="flex justify-between"><dt class="text-slate-600">VAT</dt><dd>{{ money($order->tax_amount) }}</dd></div>
    @endif
    <div class="flex justify-between"><dt class="text-slate-600">Delivery ({{ $order->shipping_method_name }})</dt><dd>{{ $order->shipping_amount > 0 ? money($order->shipping_amount) : 'Free' }}</dd></div>
    <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-slate-900"><dt>Total</dt><dd>{{ money($order->total_amount) }}</dd></div>
</dl>
