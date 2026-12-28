@props(['items'])

<dl {{ $attributes->class('grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2') }}>
    @foreach ($items as $label => $value)
        <div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="break-words font-medium text-slate-900">{{ filled($value) ? $value : '–' }}</dd></div>
    @endforeach
</dl>
