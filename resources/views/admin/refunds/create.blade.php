<x-admin-layout :title="'Refund order '.$order->order_number">
    @if ($refundable <= 0)
        <x-empty-state title="Nothing to refund" description="No received payment is left on this order." :action-url="route('admin.orders.show', $order)" action-text="Back to order" />
    @else
        <x-admin.form :action="route('admin.refunds.store', $order)" :cancel="route('admin.orders.show', $order)" submit="Create refund">
            <input type="hidden" name="request_token" value="{{ old('request_token', $requestToken) }}">
            <x-admin.panel columns>
                <p class="text-sm sm:col-span-2">Up to <strong>{{ money($refundable) }}</strong> can be refunded.</p>
                @if ($transactions->count() > 1)<x-form.select name="payment_transaction_id" label="Payment" :options="$transactions->mapWithKeys(fn ($t) => [$t->id => $t->gateway?->name.' #'.$t->id.' ('.money($t->amount).')'])" />@endif
                <x-form.input name="amount" label="Amount (Rs.)" inputmode="decimal" :value="money_input($refundable)" required />
                <x-form.select name="method" label="Method" :options="['manual' => 'Already refunded in the merchant portal', 'cash' => 'Cash returned', 'gateway' => 'Send through the gateway (Khalti only)']" required />
                <x-form.input name="gateway_reference" label="Reference" maxlength="120" help="Portal reference or cash receipt number. Not needed when sending through the gateway." />
                <x-form.input name="mobile" label="Khalti mobile (bank payments only)" maxlength="10" />
                <div class="sm:col-span-2"><x-form.textarea name="reason" label="Reason" required rows="3" maxlength="500" /></div>
                <p class="text-xs text-slate-500 sm:col-span-2">A refund cannot be undone. eSewa has no refund API, so refund in the eSewa merchant portal first and record its reference here.</p>
            </x-admin.panel>
        </x-admin.form>
    @endif
</x-admin-layout>
