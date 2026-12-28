@props(['order'])

<ol {{ $attributes->class('space-y-3 border-l-2 border-slate-200 pl-4 text-sm') }}>
    @foreach ($order->statusHistories->whereIn('type', ['status', 'payment'])->reverse() as $history)
        <li>
            <p class="font-semibold text-slate-900">{{ $history->type === 'payment' ? 'Payment: ' : '' }}{{ ucfirst(str_replace('_', ' ', $history->status)) }}</p>
            @if ($history->note)<p class="text-slate-600">{{ $history->note }}</p>@endif
            <time class="text-xs text-slate-500" datetime="{{ $history->created_at->toIso8601String() }}">{{ $history->created_at->format('d M Y, h:i A') }}</time>
        </li>
    @endforeach
</ol>
