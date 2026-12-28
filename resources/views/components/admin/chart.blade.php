@props(['title', 'points', 'type' => 'line', 'color' => '#1d4ed8', 'unit' => 'Value'])

{{-- points: list of [label, value, display]. One series on one axis, so no legend is needed. --}}
@php
    $points = collect($points)->values();
    $count = max(1, $points->count());
    $peak = (int) $points->max('value');
    // Round the axis up to 1, 2 or 5 times a power of ten so the gridlines carry readable numbers.
    $axisMax = 4;
    if ($peak > 4) {
        $step = 10 ** (int) floor(log10($peak / 4));
        foreach ([1, 2, 5, 10] as $multiple) {
            if ($step * $multiple * 4 >= $peak) { $axisMax = (int) ($step * $multiple * 4); break; }
        }
    }
    $x = fn (int $i): float => ($i + 0.5) / $count * 100;
    $y = fn (int $value): float => 100 - ($value / $axisMax * 100);
    $line = $points->map(fn ($point, $i) => round($x($i), 3).','.round($y($point['value']), 3))->implode(' ');
    $labelEvery = max(1, (int) ceil($count / 6));
@endphp

<figure {{ $attributes->class('card p-5') }} x-data="{ active: null, points: @js($points) }">
    <figcaption class="font-bold text-slate-900">{{ $title }}</figcaption>
    @if ($peak === 0)
        <p class="py-16 text-center text-sm text-slate-600">No data in this period yet.</p>
    @else
        <div class="mt-4 flex">
            <div class="relative h-52 w-14 shrink-0 text-right text-[11px] tabular-nums text-slate-500" aria-hidden="true">
                @foreach ([4, 3, 2, 1, 0] as $tick)<span class="absolute right-2 -translate-y-1/2" style="top: {{ 100 - $tick * 25 }}%">{{ Number::abbreviate($axisMax * $tick / 4, maxPrecision: 1) }}</span>@endforeach
            </div>
            <div class="min-w-0 flex-1">
                <div class="relative h-52" @mouseleave="active = null">
                    @foreach ([0, 25, 50, 75, 100] as $grid)<span class="absolute inset-x-0 border-t border-slate-200" style="top: {{ $grid }}%"></span>@endforeach
                    @if ($type === 'line')
                        <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 h-full w-full overflow-visible" aria-hidden="true">
                            <polygon points="{{ round($x(0), 3) }},100 {{ $line }} {{ round($x($count - 1), 3) }},100" fill="{{ $color }}" fill-opacity="0.1" />
                            <polyline points="{{ $line }}" fill="none" stroke="{{ $color }}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                        </svg>
                    @endif
                    <div class="absolute inset-0 flex">
                        @foreach ($points as $i => $point)
                            <div class="relative flex h-full flex-1 items-end justify-center" @mouseenter="active = {{ $i }}">
                                @if ($type === 'bar')
                                    <span class="w-3/5 max-w-[24px] rounded-t" style="height: {{ $point['value'] / $axisMax * 100 }}%; background: {{ $color }}"></span>
                                @else
                                    <span x-show="active === {{ $i }}" x-cloak class="absolute inset-y-0 w-px bg-slate-300"></span>
                                    <span x-show="active === {{ $i }}" x-cloak class="absolute h-2.5 w-2.5 -translate-y-1/2 rounded-full ring-2 ring-white" style="top: {{ $y($point['value']) }}%; background: {{ $color }}"></span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <template x-if="active !== null">
                        <div class="pointer-events-none absolute top-0 z-10 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs shadow-lg" :style="active < points.length / 2 ? `left: calc(${(active + 0.5) / points.length * 100}% + 10px)` : `right: calc(${100 - (active + 0.5) / points.length * 100}% + 10px)`">
                            <p class="font-semibold text-slate-900" x-text="points[active].display"></p><p class="text-slate-600" x-text="points[active].label"></p>
                        </div>
                    </template>
                </div>
                <div class="mt-2 flex text-[11px] text-slate-500" aria-hidden="true">
                    @foreach ($points as $i => $point)<span class="relative h-4 flex-1">@if ($i % $labelEvery === 0)<span @class(['absolute left-1/2 -translate-x-1/2 whitespace-nowrap', 'hidden sm:inline' => intdiv($i, $labelEvery) % 2 === 1])>{{ $point['label'] }}</span>@endif</span>@endforeach
                </div>
            </div>
        </div>
        <details class="mt-3 text-sm">
            <summary class="cursor-pointer text-slate-600 hover:text-slate-900">Show as table</summary>
            <div class="mt-2 max-h-56 overflow-y-auto" tabindex="0"><table class="w-full text-left"><thead><tr><th scope="col" class="py-1 font-medium">Period</th><th scope="col" class="py-1 text-right font-medium">{{ $unit }}</th></tr></thead><tbody>@foreach ($points as $point)<tr class="border-t border-slate-100"><td class="py-1">{{ $point['label'] }}</td><td class="py-1 text-right tabular-nums">{{ $point['display'] }}</td></tr>@endforeach</tbody></table></div>
        </details>
    @endif
</figure>
