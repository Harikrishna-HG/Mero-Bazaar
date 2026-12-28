@php
    $layoutComponent = ($isAdminArea ?? false) ? 'admin-layout' : 'account-layout';
@endphp

<x-dynamic-component :component="$layoutComponent" title="Notification Preferences">
    <div class="mx-auto max-w-2xl">
        <div class="mb-5">
            <{{ $h = request()->routeIs('admin.*') ? 'h2' : 'h1' }} class="text-xl font-extrabold text-slate-900">Notification Preferences</{{ $h }}>
            <p class="mt-1 text-sm text-slate-600">Choose which updates you receive by email and in your Mero Bazaar account.</p>
        </div>

        <form method="POST" action="{{ route('notifications.preferences.update') }}" class="card divide-y divide-slate-100">
            @csrf
            @method('PUT')

            <div class="p-5">
                <h2 class="text-sm font-bold text-slate-900">Delivery Channels</h2>
                <p class="text-xs text-slate-500">Master switches for each delivery method.</p>
                <div class="mt-4 space-y-3">
                    <label class="flex items-center justify-between gap-4">
                        <span>
                            <span class="block text-sm font-medium text-slate-800">In-app notifications</span>
                            <span class="block text-xs text-slate-500">Show notifications in your account notification center.</span>
                        </span>
                        <input type="hidden" name="in_app_notifications" value="0">
                        <input type="checkbox" name="in_app_notifications" value="1" @checked(old('in_app_notifications', $preference->in_app_notifications)) class="h-4 w-4 rounded border-gray-300 text-brand-700 focus:ring-brand-600">
                    </label>
                    <label class="flex items-center justify-between gap-4">
                        <span>
                            <span class="block text-sm font-medium text-slate-800">Email notifications</span>
                            <span class="block text-xs text-slate-500">Send notifications to {{ auth()->user()->email }}.</span>
                        </span>
                        <input type="hidden" name="email_notifications" value="0">
                        <input type="checkbox" name="email_notifications" value="1" @checked(old('email_notifications', $preference->email_notifications)) class="h-4 w-4 rounded border-gray-300 text-brand-700 focus:ring-brand-600">
                    </label>
                </div>
            </div>

            <div class="p-5">
                <h2 class="text-sm font-bold text-slate-900">Notification Topics</h2>
                <p class="text-xs text-slate-500">Security alerts and mandatory payment verification notices are always sent for your protection.</p>
                <div class="mt-4 space-y-3">
                    @foreach ([
                        'order_updates' => ['Order updates', 'Order placement, confirmation, shipping, delivery, and cancellation updates.'],
                        'payment_updates' => ['Payment updates', 'Successful payments, failed attempts, refunds, and billing notices.'],
                        'product_alerts' => ['Product alerts', 'Back-in-stock and price-drop updates for items you follow.'],
                        'promotions' => ['Promotions & offers', 'Special discounts, seasonal offers (e.g. Dashain/Tihar), and vouchers.'],
                        'newsletter' => ['Newsletter', 'Weekly deals digest and editorial picks.'],
                    ] as $field => [$label, $help])
                        <label class="flex items-center justify-between gap-4">
                            <span>
                                <span class="block text-sm font-medium text-slate-800">{{ $label }}</span>
                                <span class="block text-xs text-slate-500">{{ $help }}</span>
                            </span>
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $preference->{$field})) class="h-4 w-4 rounded border-gray-300 text-brand-700 focus:ring-brand-600">
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-between gap-3 p-5">
                <a href="{{ route('notifications.index') }}" class="btn-outline btn-sm">&larr; Back to notifications</a>
                <button type="submit" class="btn-primary">Save Preferences</button>
            </div>
        </form>
    </div>
</x-dynamic-component>
