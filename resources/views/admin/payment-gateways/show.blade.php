<x-admin-layout :title="'Gateway - '.$gateway->name">
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.payment-gateways.index') }}" class="text-xs font-medium text-brand-700 hover:underline">&larr; Back to Payment Gateways</a>
                <h2 class="mt-1 text-xl font-bold text-slate-900">{{ $gateway->name }} <span class="ml-1 font-mono text-sm font-normal text-slate-500">({{ strtoupper($gateway->code) }})</span></h2>
            </div>
            <a href="{{ route('admin.payment-gateways.edit', $gateway) }}" class="btn-primary">Edit Configuration</a>
        </div>

        @if (! empty($configErrors))
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
                <p class="font-semibold">Configuration warnings</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($configErrors as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card p-6">
            <dl class="grid gap-5 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Enabled for checkout</dt>
                    <dd class="mt-1"><x-status-badge :status="$gateway->is_enabled ? 'active' : 'inactive'" :label="$gateway->is_enabled ? 'Enabled' : 'Disabled'" /></dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Default gateway</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $gateway->is_default ? 'Yes' : 'No' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Environment</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $gateway->code === 'cod' ? 'Cash collection on delivery' : $gateway->modeLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Display order</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ (int) $gateway->display_order }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Merchant ID / Product Code</dt>
                    <dd class="mt-1 font-mono text-sm text-slate-800">{{ $gateway->merchant_id ?: 'Not set' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Secret Key (encrypted)</dt>
                    <dd class="mt-1 font-mono text-sm text-slate-800">
                        {{ $gateway->code === 'cod' ? 'Not applicable' : ($gateway->hasSecret() ? $gateway->maskedSecret().' (configured)' : 'Not configured') }}
                    </dd>
                </div>
                @if ($gateway->public_key)
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-slate-500">Public Key</dt>
                        <dd class="mt-1 break-all font-mono text-xs text-slate-800">{{ $gateway->public_key }}</dd>
                    </div>
                @endif
                @if ($gateway->description)
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-slate-500">Description shown to customers</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $gateway->description }}</dd>
                    </div>
                @endif
                @if ($gateway->updatedBy)
                    <div class="sm:col-span-2 border-t border-slate-100 pt-4 text-xs text-slate-500">
                        Last updated by <strong class="text-slate-700">{{ $gateway->updatedBy->name }}</strong>
                        {{ $gateway->updated_at ? ' on '.$gateway->updated_at->format('d M Y, H:i') : '' }}
                    </div>
                @endif
            </dl>
        </div>

        @if ($gateway->code === 'esewa')
            <div class="card border-emerald-200 bg-emerald-50/60 p-5 text-xs leading-relaxed text-emerald-950">
                <p class="font-bold">eSewa refund policy</p>
                <p class="mt-1">eSewa ePay v2 does not provide a public merchant API to initiate refunds. Issue approved refunds from your eSewa merchant portal, then record the portal reference under <strong>Admin &rarr; Refunds &rarr; New Refund</strong> choosing method "Manual / Offline Gateway".</p>
            </div>
        @elseif ($gateway->code === 'khalti')
            <div class="card border-purple-200 bg-purple-50/60 p-5 text-xs leading-relaxed text-purple-950">
                <p class="font-bold">Khalti refund safety</p>
                <p class="mt-1">Khalti API refunds go to <code>/api/merchant-transaction/{transaction_id}/refund/</code> (outside <code>/api/v2/</code>). If Khalti responds with an error or a network timeout occurs, the refund is marked <code>failed</code> and is never retried automatically. Verify in your Khalti merchant dashboard first.</p>
            </div>
        @endif
    </div>
</x-admin-layout>
