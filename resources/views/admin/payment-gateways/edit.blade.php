<x-admin-layout :title="'Configure '.$gateway->name">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('admin.payment-gateways.index') }}" class="text-xs font-medium text-brand-700 hover:underline">&larr; Back to Payment Gateways</a>
            <h2 class="mt-1 text-xl font-bold text-slate-900">Configure {{ $gateway->name }}</h2>
            <p class="mt-1 text-sm text-slate-600">Environment: <strong>{{ $gateway->code === 'cod' ? 'Cash on Delivery' : $gateway->modeLabel() }}</strong></p>
        </div>

        @if (! empty($configErrors))
            <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-xs text-blue-900">
                <p class="font-semibold">Current configuration notes:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5">
                    @foreach ($configErrors as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.payment-gateways.update', $gateway) }}" class="card space-y-6 p-6">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="label">Display Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $gateway->name) }}" class="input" maxlength="100">
                </div>
                <div>
                    <label for="display_order" class="label">Display Order</label>
                    <input id="display_order" type="number" name="display_order" value="{{ old('display_order', $gateway->display_order) }}" min="0" max="9999" class="input">
                </div>
            </div>

            <div>
                <label for="description" class="label">Checkout Description</label>
                <textarea id="description" name="description" rows="2" class="input" maxlength="1000">{{ old('description', $gateway->description) }}</textarea>
            </div>

            <div class="grid gap-4 rounded-xl bg-slate-50 p-4 sm:grid-cols-3">
                <label class="flex items-start gap-2.5 text-sm font-medium text-slate-800">
                    <input type="hidden" name="is_enabled" value="0">
                    <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $gateway->is_enabled)) class="mt-0.5 rounded border-gray-300 text-brand-700 focus:ring-brand-600">
                    <span>Enable gateway</span>
                </label>
                @if ($gateway->code !== 'cod')
                    <label class="flex items-start gap-2.5 text-sm font-medium text-slate-800">
                        <input type="hidden" name="is_sandbox" value="0">
                        <input type="checkbox" name="is_sandbox" value="1" @checked(old('is_sandbox', $gateway->is_sandbox)) class="mt-0.5 rounded border-gray-300 text-brand-700 focus:ring-brand-600">
                        <span>Sandbox / Test mode</span>
                    </label>
                @else
                    <input type="hidden" name="is_sandbox" value="1">
                @endif
                <label class="flex items-start gap-2.5 text-sm font-medium text-slate-800">
                    <input type="hidden" name="is_default" value="0">
                    <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $gateway->is_default)) class="mt-0.5 rounded border-gray-300 text-brand-700 focus:ring-brand-600">
                    <span>Set as default</span>
                </label>
            </div>

            @if ($gateway->code !== 'cod')
                <div class="space-y-5 border-t border-slate-100 pt-5">
                    <div>
                        <label for="merchant_id" class="label">
                            {{ $gateway->code === 'esewa' ? 'Product Code / Merchant Code (e.g. EPAYTEST for sandbox)' : 'Merchant ID / Client Label (optional for Khalti KPG-2)' }}
                        </label>
                        <input id="merchant_id" type="text" name="merchant_id" value="{{ old('merchant_id', $gateway->merchant_id) }}" class="input font-mono" autocomplete="off" maxlength="191" placeholder="{{ $gateway->code === 'esewa' ? 'EPAYTEST' : 'Optional' }}">
                        @error('merchant_id')<p class="form-error">{{ $message }}</p>@enderror
                        @if ($gateway->code === 'esewa')
                            <p class="mt-1.5 text-xs text-slate-500">For eSewa sandbox, product code is typically <code>EPAYTEST</code>. For live payments, use the merchant product code issued by eSewa after onboarding.</p>
                        @endif
                    </div>

                    <div>
                        <label for="public_key" class="label">Public Key (optional)</label>
                        <input id="public_key" type="text" name="public_key" value="{{ old('public_key', $gateway->public_key) }}" class="input font-mono" autocomplete="off" maxlength="1000">
                    </div>

                    <div>
                        <label for="secret_key" class="label">
                            {{ $gateway->code === 'esewa' ? 'eSewa HMAC Secret Key' : 'Khalti Secret Key' }}
                            @if ($gateway->hasSecret())
                                <span class="ml-1 text-xs font-normal text-emerald-700">(currently configured — never displayed)</span>
                            @endif
                        </label>
                        <input id="secret_key" type="password" name="secret_key" value="" class="input font-mono" autocomplete="new-password" maxlength="1000"
                               placeholder="{{ $gateway->hasSecret() ? 'Configured — leave blank to keep current secret' : 'Enter secret key' }}">
                        @error('secret_key')<p class="form-error">{{ $message }}</p>@enderror
                        <p class="mt-1.5 text-xs text-slate-500">Encrypted before storage. Leave blank to preserve the existing secret. Never share this key publicly or paste it into URLs.</p>
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5">
                <p class="text-xs text-slate-500">Every change is recorded in the audit log with secrets masked.</p>
                <div class="flex gap-2">
                    <a href="{{ route('admin.payment-gateways.show', $gateway) }}" class="btn-outline">Cancel</a>
                    <button type="submit" class="btn-primary">Save Configuration</button>
                </div>
            </div>
        </form>
    </div>
</x-admin-layout>
