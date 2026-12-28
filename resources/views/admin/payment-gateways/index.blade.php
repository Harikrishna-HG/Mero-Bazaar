<x-admin-layout title="Payment Gateways">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Payment Gateway Configuration</h2>
                <p class="mt-1 text-sm text-slate-600">Super Admin only. Credentials are encrypted at rest and never logged or displayed in plaintext.</p>
            </div>
        </div>

        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-xs leading-relaxed text-blue-900">
            <p class="font-bold">Gateway security &amp; refund rules</p>
            <ul class="mt-1.5 list-inside list-disc space-y-1">
                <li>eSewa and Khalti are seeded disabled in sandbox mode. Enable a gateway only after entering valid credentials for the selected environment.</li>
                <li>Live mode rejects well-known public sandbox test credentials.</li>
                <li>eSewa refunds: ePay v2 has no public refund-initiation API. Refund in the eSewa merchant portal, then record the reference under Admin &rarr; Refunds (method: Manual).</li>
                <li>Khalti refunds are sent directly to Khalti's merchant endpoint and are <strong>never auto-retried</strong>. Always verify a failed attempt in your Khalti merchant account before trying again.</li>
            </ul>
        </div>

        <div class="table-wrapper">
            <table class="min-w-full divide-y divide-slate-100">
                <thead>
                    <tr>
                        <th class="table-th">Gateway</th>
                        <th class="table-th">Status</th>
                        <th class="table-th">Environment</th>
                        <th class="table-th">Merchant ID / Product Code</th>
                        <th class="table-th">Secret</th>
                        <th class="table-th">Configuration Health</th>
                        <th class="table-th text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($gateways as $gateway)
                        @php $errors = $readiness[$gateway->id] ?? []; @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="table-td">
                                <p class="font-bold text-slate-900">{{ $gateway->name }}</p>
                                <p class="font-mono text-xs uppercase text-slate-500">{{ $gateway->code }}</p>
                            </td>
                            <td class="table-td">
                                <div class="flex flex-col items-start gap-1">
                                    <x-status-badge :status="$gateway->is_enabled ? 'active' : 'inactive'" :label="$gateway->is_enabled ? 'Enabled' : 'Disabled'" />
                                    @if ($gateway->is_default)
                                        <span class="badge bg-brand-100 text-brand-800">Default</span>
                                    @endif
                                </div>
                            </td>
                            <td class="table-td">
                                @if ($gateway->code === 'cod')
                                    <span class="text-xs text-slate-600">Cash collection</span>
                                @else
                                    <x-status-badge :status="$gateway->is_sandbox ? 'pending' : 'paid'" :label="$gateway->modeLabel()" />
                                @endif
                            </td>
                            <td class="table-td font-mono text-xs">{{ $gateway->merchant_id ?: '—' }}</td>
                            <td class="table-td">
                                @if ($gateway->code === 'cod')
                                    <span class="text-xs text-slate-400">Not required</span>
                                @elseif ($gateway->hasSecret())
                                    <span class="font-mono text-xs text-emerald-700">{{ $gateway->maskedSecret() }}</span>
                                @else
                                    <span class="text-xs text-rose-600">Not set</span>
                                @endif
                            </td>
                            <td class="table-td whitespace-normal">
                                @if (empty($errors))
                                    <span class="text-xs font-semibold text-emerald-700">Ready</span>
                                @else
                                    <ul class="list-inside list-disc text-xs text-amber-800">
                                        @foreach ($errors as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                            <td class="table-td text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.payment-gateways.show', $gateway) }}" class="btn-outline btn-sm">View</a>
                                    <a href="{{ route('admin.payment-gateways.edit', $gateway) }}" class="btn-primary btn-sm">Configure</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="table-td py-8 text-center text-slate-500">No payment gateways found. Run database seeders to seed eSewa, Khalti, and COD.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
