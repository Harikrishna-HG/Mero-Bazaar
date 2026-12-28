<x-account-layout title="Request a return">
    <h1 class="text-xl font-extrabold">Return items from {{ $order->order_number }}</h1>
    <form method="POST" action="{{ route('account.returns.store', $order) }}" class="card mt-5 space-y-5 p-5">
        @csrf
        <fieldset>
            <legend class="label">How many of each item are you returning?</legend>
            <div class="divide-y divide-slate-100">
                @foreach ($order->items as $item)
                    <div class="flex items-center justify-between gap-4 py-3 text-sm"><label for="return-{{ $item->id }}"><span class="font-medium">{{ $item->product_name }}</span> <span class="text-slate-500">{{ $item->variant_name }} (ordered {{ $item->quantity }})</span></label><input id="return-{{ $item->id }}" type="number" name="quantities[{{ $item->id }}]" min="0" max="{{ $item->quantity }}" value="{{ old('quantities.'.$item->id, 0) }}" class="!w-20 shrink-0"></div>
                @endforeach
            </div>
            @error('quantities')<p class="form-error">{{ $message }}</p>@enderror
        </fieldset>
        <x-form.select name="reason" label="Reason" :options="array_combine($reasons, $reasons)" placeholder="Choose a reason" required />
        <x-form.select name="resolution" label="What would you like?" :options="['refund' => 'Refund', 'replacement' => 'Replacement']" required />
        <x-form.textarea name="description" label="Details (optional)" maxlength="1000" />
        <button class="btn-primary">Submit request</button>
    </form>
</x-account-layout>
