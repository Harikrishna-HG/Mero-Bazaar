@props(['address' => null, 'provinces' => []])

<div class="grid gap-4 sm:grid-cols-2">
    <x-form.input name="full_name" label="Full name" :value="$address?->full_name ?? auth()->user()->name" required autocomplete="name" maxlength="120" />
    <x-form.input name="phone" label="Mobile number" type="tel" :value="$address?->phone ?? auth()->user()->phone" required autocomplete="tel" placeholder="98XXXXXXXX" />
    {{ $slot }}
    <x-form.input name="municipality" label="Municipality / rural municipality" :value="$address?->municipality" required maxlength="120" />
    <x-form.input name="ward_number" label="Ward number" type="number" min="1" max="35" :value="$address?->ward_number" required />
    <x-form.input name="street" label="Street / tole" :value="$address?->street" required maxlength="190" autocomplete="street-address" />
    <x-form.input name="landmark" label="Landmark (optional)" :value="$address?->landmark" maxlength="190" />
    <x-form.input name="postal_code" label="Postal code (optional)" :value="$address?->postal_code" inputmode="numeric" maxlength="5" autocomplete="postal-code" />
</div>
