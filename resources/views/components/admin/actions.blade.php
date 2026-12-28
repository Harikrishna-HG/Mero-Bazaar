@props(['name' => 'item', 'view' => null, 'edit' => null, 'delete' => null, 'deleteLabel' => 'Delete', 'confirm' => null])

<td class="table-td text-right">
    <div class="flex justify-end gap-1">
        @if ($view)<a href="{{ $view }}" class="btn-ghost btn-sm">View<span class="sr-only"> {{ $name }}</span></a>@endif
        @if ($edit)<a href="{{ $edit }}" class="btn-ghost btn-sm">Edit<span class="sr-only"> {{ $name }}</span></a>@endif
        {{ $slot }}
        @if ($delete)
            <form method="POST" action="{{ $delete }}" x-data @submit="confirm(@js($confirm ?? $deleteLabel.' '.$name.'?')) || $event.preventDefault()">
                @csrf @method('DELETE')
                <button class="btn-ghost btn-sm text-rose-700 hover:text-rose-800">{{ $deleteLabel }}<span class="sr-only"> {{ $name }}</span></button>
            </form>
        @endif
    </div>
</td>
