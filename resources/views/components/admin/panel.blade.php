@props(['title' => null, 'columns' => false])

<section {{ $attributes->class('card p-5') }}>
    @if ($title)<h2 class="mb-4 font-bold text-slate-900">{{ $title }}</h2>@endif
    <div @class(['grid gap-4 sm:grid-cols-2' => $columns, 'space-y-4' => ! $columns])>{{ $slot }}</div>
</section>
