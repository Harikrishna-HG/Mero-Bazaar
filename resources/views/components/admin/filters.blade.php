@props(['placeholder' => 'Search', 'statuses' => [], 'searchName' => 'q', 'create' => null, 'createLabel' => 'Create'])

<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <form method="GET" class="flex flex-wrap items-end gap-2" role="search">
        <div>
            <label for="filter-search" class="sr-only">{{ $placeholder }}</label>
            <input id="filter-search" type="search" name="{{ $searchName }}" value="{{ request($searchName) }}" placeholder="{{ $placeholder }}" class="!w-64 max-w-full">
        </div>
        @if ($statuses !== [])
            <div>
                <label for="filter-status" class="sr-only">Status</label>
                <select id="filter-status" name="status" class="!w-auto">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $value => $label)<option value="{{ $value }}" @selected((string) request('status') === (string) $value)>{{ $label }}</option>@endforeach
                </select>
            </div>
        @endif
        {{ $slot }}
        <button class="btn-secondary">Filter</button>
        @if (request()->query())<a href="{{ url()->current() }}" class="btn-ghost">Clear</a>@endif
    </form>
    @if ($create)<a href="{{ $create }}" class="btn-primary">{{ $createLabel }}</a>@endif
</div>
