@props(['totals'])

<div class="flex justify-between"><dt class="text-slate-600">Subtotal</dt><dd>{{ money($totals['subtotal']) }}</dd></div>
@if ($totals['discount'] > 0)
    <div class="flex justify-between text-emerald-700"><dt>Discount ({{ $totals['coupon_code'] }})</dt><dd>-{{ money($totals['discount']) }}</dd></div>
@endif
@if ($totals['tax'] > 0)
    <div class="flex justify-between"><dt class="text-slate-600">VAT</dt><dd>{{ money($totals['tax']) }}</dd></div>
@endif
