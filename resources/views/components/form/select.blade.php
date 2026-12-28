@props(['name', 'label', 'options' => [], 'value' => null, 'placeholder' => null, 'help' => null, 'required' => false])

@php
    $fieldId = $attributes->get('id', $name);
    $current = (string) old($name, $value);
@endphp

<div>
    <label for="{{ $fieldId }}" class="label">{{ $label }} @if ($required)<span class="text-rose-600" aria-hidden="true">*</span>@endif</label>
    <select id="{{ $fieldId }}" name="{{ $name }}" @required($required) {{ $attributes->except('id')->class(['input', 'input-error' => $errors->has($name)]) }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($current === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if ($help)<p class="mt-1 text-xs text-slate-500">{{ $help }}</p>@endif
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
</div>
