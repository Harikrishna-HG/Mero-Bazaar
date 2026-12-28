@props(['order'])

@php
    $steps = ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
    $position = array_search($order->status, array_keys($steps), true);
@endphp

@if ($position === false)
    <p class="rounded-lg bg-slate-100 px-4 py-3 text-sm text-slate-700">This order was <strong>{{ strtolower($order->statusLabel()) }}</strong>{{ $order->cancellation_reason ? ': '.$order->cancellation_reason : '.' }}</p>
@else
    <ol class="grid grid-cols-5 gap-1" aria-label="Order progress">
        @foreach (array_values($steps) as $index => $label)
            <li @if ($index === $position) aria-current="step" @endif>
                <span @class(['block h-1.5 rounded-full', 'bg-emerald-600' => $index <= $position, 'bg-slate-200' => $index > $position])></span>
                <span @class(['mt-2 block text-center text-[11px] sm:text-xs', 'font-semibold text-slate-900' => $index <= $position, 'text-slate-500' => $index > $position])>{{ $label }}</span>
            </li>
        @endforeach
    </ol>
@endif
