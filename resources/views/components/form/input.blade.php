@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'required' => false])

@php
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $fieldId = $attributes->get('id', str_replace('.', '-', $errorKey));
    $hasError = $errors->has($errorKey);
@endphp

<div>
    <label for="{{ $fieldId }}" class="label">{{ $label }} @if ($required)<span class="text-rose-600" aria-hidden="true">*</span>@endif</label>
    <input id="{{ $fieldId }}" type="{{ $type }}" name="{{ $name }}"
        @unless (in_array($type, ['password', 'file'])) value="{{ old($errorKey, $value) }}" @endunless
        @required($required)
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @endif
        {{ $attributes->except('id')->class(['input', 'input-error' => $hasError]) }}>
    @if ($help)<p class="mt-1 text-xs text-slate-500">{{ $help }}</p>@endif
    @error($errorKey)<p id="{{ $fieldId }}-error" class="form-error">{{ $message }}</p>@enderror
</div>
