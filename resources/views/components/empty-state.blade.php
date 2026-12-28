@props([
    'title' => 'Nothing found',
    'description' => null,
    'actionUrl' => null,
    'actionText' => null,
])

<div {{ $attributes->merge(['class' => 'card flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-brand-50 text-brand-600" aria-hidden="true">
        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m16.5 0l-2.25-3h-13.5l-2.25 3m16.5 0v1.5a2.25 2.25 0 01-2.25 2.25H5.25a2.25 2.25 0 01-2.25-2.25V7.5"/></svg>
    </div>
    <h3 class="mt-4 text-base font-bold text-slate-900">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1.5 max-w-md text-sm text-slate-500">{{ $description }}</p>
    @endif
    @if ($actionUrl && $actionText)
        <a href="{{ $actionUrl }}" class="btn-primary mt-5">{{ $actionText }}</a>
    @endif
    @if (isset($slot) && trim((string) $slot) !== '')
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
