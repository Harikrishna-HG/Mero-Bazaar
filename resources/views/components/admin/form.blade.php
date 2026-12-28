@props(['action', 'method' => 'POST', 'cancel', 'submit' => 'Save'])

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" {{ $attributes->class('max-w-4xl space-y-6') }} x-data="{ sending: false }" @submit="sending ? $event.preventDefault() : sending = true">
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    {{ $slot }}
    <div class="flex gap-3"><button class="btn-primary" :disabled="sending">{{ $submit }}</button><a href="{{ $cancel }}" class="btn-outline">Cancel</a></div>
</form>
