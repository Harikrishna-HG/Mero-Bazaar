@props(['title', 'url' => null, 'linkText' => 'View all'])

<div class="flex items-end justify-between gap-4">
    <h2 {{ $attributes->class('text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl') }}>{{ $title }}</h2>
    @if ($url)<a href="{{ $url }}" class="shrink-0 text-sm font-semibold text-brand-700 hover:underline">{{ $linkText }}<span class="sr-only">: {{ $title }}</span></a>@endif
</div>
