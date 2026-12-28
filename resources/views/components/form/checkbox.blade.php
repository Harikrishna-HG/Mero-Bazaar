@props(['name', 'label', 'checked' => false, 'help' => null])

<div>
    <label class="flex items-start gap-2.5 text-sm text-slate-700">
        <input type="hidden" name="{{ $name }}" value="0">
        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked))
            {{ $attributes->class('mt-0.5 rounded border-gray-300 text-brand-700 focus:ring-brand-600') }}>
        <span>
            <span class="font-medium">{{ $label }}</span>
            @if ($help)<span class="block text-xs text-slate-500">{{ $help }}</span>@endif
        </span>
    </label>
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
</div>
