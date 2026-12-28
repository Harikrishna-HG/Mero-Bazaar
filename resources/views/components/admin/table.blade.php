@props(['headers', 'rows', 'empty' => 'Nothing found', 'emptyHelp' => 'Try a different search or filter.'])

@if ($rows->isEmpty())
    <x-empty-state :title="$empty" :description="request()->query() ? $emptyHelp : null" />
@else
    <div class="table-wrapper relative" tabindex="0" role="region" aria-label="Results table">
        <table class="min-w-full">
            <thead><tr>@foreach ($headers as $header)<th scope="col" class="table-th">@if ($header === 'Actions')<span class="sr-only">Actions</span>@else{{ $header }}@endif</th>@endforeach</tr></thead>
            <tbody>{{ $slot }}</tbody>
        </table>
    </div>
    @if (method_exists($rows, 'links'))<div class="mt-4">{{ $rows->links() }}</div>@endif
@endif
