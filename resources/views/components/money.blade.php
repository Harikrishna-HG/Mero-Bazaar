@props(['paisa' => null, 'amount' => null, 'withDecimals' => true])

@php
    $value = (int) ($paisa ?? $amount ?? 0);
@endphp

<span {{ $attributes }}>{{ money($value, (bool) $withDecimals) }}</span>
