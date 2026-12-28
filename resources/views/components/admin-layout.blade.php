@props(['title' => null])

@php
    $user = auth()->user();
    $isSuper = $user?->isSuperAdmin() ?? false;
    $adminNav = [
        'Overview' => [
            ['admin.dashboard', 'Dashboard'],
            ['admin.reports.index', 'Reports'],
        ],
        'Sales & Payments' => [
            ['admin.orders.index', 'Orders'],
            ['admin.payments.index', 'Payments'],
            ['admin.returns.index', 'Returns'],
            ['admin.refunds.index', 'Refunds'],
        ],
        'Catalog & Stock' => [
            ['admin.products.index', 'Products'],
            ['admin.variants.index', 'Variants'],
            ['admin.categories.index', 'Categories'],
            ['admin.brands.index', 'Brands'],
            ['admin.inventory.index', 'Inventory'],
            ['admin.reviews.index', 'Reviews'],
        ],
        'Content & Marketing' => [
            ['admin.coupons.index', 'Coupons'],
            ['admin.banners.index', 'Banners'],
            ['admin.pages.index', 'Pages'],
            ['admin.faqs.index', 'FAQs'],
            ['admin.blog-posts.index', 'Blog Posts'],
            ['admin.blog-categories.index', 'Blog Categories'],
            ['admin.shipping-methods.index', 'Shipping Methods'],
            ['admin.shipping-zones.index', 'Shipping Zones'],
        ],
        'Customers & Support' => [
            ['admin.customers.index', 'Customers'],
            ['admin.contact-messages.index', 'Contact Messages'],
            ['admin.newsletter-subscribers.index', 'Newsletter'],
        ],
        'Administration' => [
            ['admin.settings.index', 'Store Settings'],
            ['admin.payment-gateways.index', 'Payment Gateways', 'super'],
            ['admin.administrators.index', 'Administrators', 'super'],
            ['admin.activity-logs.index', 'Audit Logs', 'super'],
            ['admin.notifications.index', 'Notifications'],
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $title ? $title.' | ' : '' }}Admin &middot; Mero Bazaar</title>
    @if (setting('store_favicon'))<link rel="icon" href="{{ Storage::disk('public')->url(setting('store_favicon')) }}">@else<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'%3E%3Crect width='48' height='48' rx='11' fill='%231e40af'/%3E%3Cpath d='M13 23h22l-1.8 14.5a2.5 2.5 0 01-2.5 2.5H17.3a2.5 2.5 0 01-2.5-2.5z' fill='%2310b981'/%3E%3C/svg%3E">@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-slate-100 font-sans text-slate-900 antialiased" x-data="{ sidebarOpen: false }">
    <a href="#admin-main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-brand-700 focus:px-3 focus:py-2 focus:text-white">Skip to content</a>

    <div class="min-h-screen lg:flex">
        {{-- Sidebar backdrop on mobile --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" style="display: none;" aria-hidden="true"></div>

        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-slate-900 text-slate-200 transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:shrink-0 lg:translate-x-0" aria-label="Admin sidebar">
            <div class="flex h-16 items-center justify-between border-b border-slate-800 px-4">
                <a href="{{ \Illuminate\Support\Facades\Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin') }}" class="flex items-center gap-2.5">
                    <x-application-logo class="h-9 w-9" />
                    <div>
                        <span class="block text-sm font-bold text-white">Mero Bazaar</span>
                        <span class="block text-[11px] text-emerald-400">Administration Panel</span>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false" class="rounded p-1 text-slate-400 hover:text-white lg:hidden" aria-label="Close sidebar">&times;</button>
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
                @foreach ($adminNav as $group => $items)
                    @php
                        $visibleItems = array_filter($items, function ($item) use ($isSuper) {
                            if (isset($item[2]) && $item[2] === 'super' && ! $isSuper) {
                                return false;
                            }
                            return \Illuminate\Support\Facades\Route::has($item[0]);
                        });
                    @endphp
                    @if (! empty($visibleItems))
                        <div>
                            <p class="px-3 text-[10px] font-bold uppercase tracking-widest text-slate-500">{{ $group }}</p>
                            <div class="mt-1.5 space-y-0.5">
                                @foreach ($visibleItems as [$routeName, $label])
                                    <a href="{{ route($routeName) }}"
                                       class="flex items-center justify-between rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs($routeName) || (str_ends_with($routeName, '.index') && request()->routeIs(str_replace('.index', '.*', $routeName))) ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                        <span>{{ $label }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </nav>

            <div class="border-t border-slate-800 p-4 text-xs text-slate-400">
                <p class="font-semibold text-slate-200">{{ $user?->name }}</p>
                <p class="mt-0.5">{{ $user?->roleLabel() }}</p>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 shadow-sm sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" @click="sidebarOpen = true" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Open admin menu">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <h1 class="truncate text-lg font-bold text-slate-900">{{ $title ?: 'Dashboard' }}</h1>
                </div>
                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn-outline btn-sm hidden sm:inline-flex">View Storefront &nearr;</a>
                    <x-notification-bell :unread="$user->unreadNotifications()->count()" :history-url="route('admin.notifications.index')" />
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-danger btn-sm whitespace-nowrap">Log out</button>
                    </form>
                </div>
            </header>

            <main id="admin-main" class="flex-1 p-4 sm:p-6 lg:p-8">
                @foreach ([
                    'status' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                    'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                    'error' => 'border-rose-200 bg-rose-50 text-rose-800',
                    'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
                    'info' => 'border-blue-200 bg-blue-50 text-blue-800',
                ] as $key => $flashClass)
                    @if (session($key))
                        <div class="mb-4 rounded-xl border px-4 py-3 text-sm {{ $flashClass }}" role="{{ $key === 'error' ? 'alert' : 'status' }}">
                            {{ session($key) }}
                        </div>
                    @endif
                @endforeach
                @if (isset($errors) && $errors->any())
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <p class="font-semibold">Please fix the following errors:</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
