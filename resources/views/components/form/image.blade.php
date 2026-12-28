@props(['name', 'label', 'current' => null, 'required' => false, 'help' => 'JPG, PNG or WebP, up to 2 MB.'])

<div>
    <label for="{{ $name }}" class="label">{{ $label }} @if ($required)<span class="text-rose-600" aria-hidden="true">*</span>@endif</label>
    @if ($current)<img src="{{ $current }}" alt="Current {{ strtolower($label) }}" class="mb-2 h-24 w-auto rounded-lg border border-slate-200 object-cover">@endif
    <input id="{{ $name }}" type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" @required($required)
        class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-800 hover:file:bg-brand-100">
    <p class="mt-1 text-xs text-slate-500">{{ $help }}@if ($current) Leave empty to keep the current image.@endif</p>
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
</div>
