@props(['items' => []])

<nav class="flex flex-wrap items-center gap-2 text-xs text-slate-500" aria-label="Breadcrumb">
    <a href="{{ route('home') }}" class="hover:text-brand-700">{{ __('Home') }}</a>
    @foreach ($items as $label => $url)
        <span aria-hidden="true">/</span>
        @if ($url)
            <a href="{{ $url }}" class="hover:text-brand-700">{{ $label }}</a>
        @else
            <span class="font-medium text-slate-700" aria-current="page">{{ $label }}</span>
        @endif
    @endforeach
</nav>
