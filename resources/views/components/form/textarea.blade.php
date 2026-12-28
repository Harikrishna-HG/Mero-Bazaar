@props(['name', 'label', 'value' => null, 'help' => null, 'required' => false, 'rows' => 4])

@php($fieldId = $attributes->get('id', $name))

<div>
    <label for="{{ $fieldId }}" class="label">{{ $label }} @if ($required)<span class="text-rose-600" aria-hidden="true">*</span>@endif</label>
    <textarea id="{{ $fieldId }}" name="{{ $name }}" rows="{{ $rows }}" @required($required)
        @error($name) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @enderror
        {{ $attributes->except('id')->class(['input', 'input-error' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    @if ($help)<p class="mt-1 text-xs text-slate-500">{{ $help }}</p>@endif
    @error($name)<p id="{{ $fieldId }}-error" class="form-error">{{ $message }}</p>@enderror
</div>
