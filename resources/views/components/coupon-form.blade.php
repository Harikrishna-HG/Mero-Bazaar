@props(['totals'])

@if ($totals['coupon_code'])
    <div class="flex items-center justify-between gap-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm">
        <span>Coupon <strong>{{ $totals['coupon_code'] }}</strong></span>
        <form method="POST" action="{{ route('cart.coupon.remove') }}">@csrf @method('DELETE')<button class="font-semibold text-rose-700 hover:underline">Remove</button></form>
    </div>
    @if ($totals['coupon_error'])<p class="form-error" role="alert">{{ $totals['coupon_error'] }}</p>@endif
@else
    <form method="POST" action="{{ route('cart.coupon.apply') }}">
        @csrf
        <label for="coupon_code" class="label">Coupon code</label>
        <div class="flex gap-2"><input id="coupon_code" type="text" name="coupon_code" value="{{ old('coupon_code') }}" maxlength="50" required class="uppercase"><button class="btn-outline shrink-0">Apply</button></div>
        @error('coupon_code')<p class="form-error">{{ $message }}</p>@enderror
    </form>
@endif
