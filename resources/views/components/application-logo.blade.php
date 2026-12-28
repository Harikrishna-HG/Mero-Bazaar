@if (setting('store_logo'))
<img src="{{ Storage::disk('public')->url(setting('store_logo')) }}" alt="{{ setting('store_name', 'Mero Bazaar') }} logo" {{ $attributes->class('object-contain') }}>
@else
<svg viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg" {{ $attributes }} role="img" aria-label="Mero Bazaar logo">
    <rect x="2" y="2" width="44" height="44" rx="11" fill="#1e40af"/>
    <path d="M8 25 L15 14 L20 20 L25 12 L33 25 Z" fill="#ffffff" opacity="0.92"/>
    <path d="M13 23 h22 l-1.8 14.5 a2.5 2.5 0 0 1 -2.5 2.5 h-13.4 a2.5 2.5 0 0 1 -2.5 -2.5 Z" fill="#10b981"/>
    <path d="M19.5 26 v-3.5 a4.5 4.5 0 0 1 9 0 V26" fill="none" stroke="#ffffff" stroke-width="2.4" stroke-linecap="round"/>
</svg>
@endif
