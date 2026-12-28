@props(['rating' => 0])

@php($filled = (int) round((float) $rating))

<span {{ $attributes->class('inline-flex text-amber-500') }} role="img" aria-label="{{ number_format((float) $rating, 1) }} out of 5 stars">
    @for ($i = 1; $i <= 5; $i++)<span aria-hidden="true" @class(['text-slate-300' => $i > $filled])>&#9733;</span>@endfor
</span>
