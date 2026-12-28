@props([
    'title' => null,
    'metaDescription' => null,
    'canonical' => null,
    'ogImage' => null,
    'ogType' => 'website',
    'jsonLd' => null,
])

@php
    use Illuminate\Support\Facades\Route;

    $link = fn (string $name, mixed $params = []) => Route::has($name) ? route($name, $params) : url('/');
    $storeName = (string) setting('store_name', 'Mero Bazaar');
    $storeTagline = (string) setting('store_tagline', 'Your Market, Your Choice');
    $pageTitle = $title ?: ($storeName.' - '.$storeTagline);
    if ($title && ! str_contains($title, $storeName)) {
        $pageTitle = $title.' | '.$storeName;
    }
    $description = $metaDescription ?: (string) setting('store_meta_description', 'Mero Bazaar (मेरो बजार) - Shop electronics, fashion, home essentials and more across Nepal. Prices in NPR with nationwide delivery.');
    $canonicalUrl = $canonical ?: url()->current();

    if (is_array($jsonLd)) {
        $jsonLdOutput = json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    } elseif (is_string($jsonLd)) {
        $jsonLdOutput = str_replace('</', '<\/', $jsonLd);
    } else {
        $jsonLdOutput = null;
    }

    $cartCount = 0;
    $wishlistCount = 0;
    $unreadNotifications = 0;
    $navCategories = collect();
    $paymentNames = collect();
    try {
        $paymentNames = app(\App\Services\Payments\PaymentManager::class)->availableGateways()->pluck('name');
        $cartService = app(\App\Services\CartService::class);
        $cartCount = $cartService->itemCount();
        if (auth()->check()) {
            $wishlistCount = (int) auth()->user()->wishlistItems()->count();
            $unreadNotifications = (int) auth()->user()->unreadNotifications()->count();
        }
        $navCategories = \App\Models\Category::where('is_active', true)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'slug']);
    } catch (\Throwable) {
        // Never break rendering during migrations or maintenance operations.
    }
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="{{ $storeName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        <meta name="twitter:card" content="summary_large_image">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $description }}">
    @if (setting('store_favicon'))<link rel="icon" href="{{ Storage::disk('public')->url(setting('store_favicon')) }}">@else<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'%3E%3Crect width='48' height='48' rx='11' fill='%231e40af'/%3E%3Cpath d='M8 25 L15 14 L20 20 L25 12 L33 25 Z' fill='%23ffffff'/%3E%3Cpath d='M13 23 h22 l-1.8 14.5 a2.5 2.5 0 0 1 -2.5 2.5 h-13.4 a2.5 2.5 0 0 1 -2.5 -2.5 Z' fill='%2310b981'/%3E%3C/svg%3E">@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($jsonLdOutput)
        <script type="application/ld+json">{!! $jsonLdOutput !!}</script>
    @endif
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-slate-50 font-sans text-slate-900 antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-brand-700 focus:px-4 focus:py-2 focus:text-white">Skip to main content</a>

    {{-- Top announcement / utility strip --}}
    <div class="bg-brand-900 text-xs text-brand-50">
        <div class="container-page flex flex-wrap items-center justify-between gap-2 py-2">
            <div class="flex flex-wrap items-center gap-3">
                <span class="font-semibold">{{ setting('announcement_text') ?: __('Your Market, Your Choice').' · मेरो बजार' }}</span>
                <span class="hidden text-brand-200 sm:inline">|</span>
                <span class="hidden text-brand-100 sm:inline">{{ setting('store_phone', '+977-1-5970123') }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if (Route::has('order-tracking'))
                    <a href="{{ route('order-tracking') }}" class="hover:text-white hover:underline">Track Order</a>
                @endif
                @if (Route::has('faq'))
                    <a href="{{ route('faq') }}" class="hover:text-white hover:underline">Help / FAQ</a>
                @endif
                @if (Route::has('contact'))
                    <a href="{{ route('contact') }}" class="hover:text-white hover:underline">Contact</a>
                @endif
                <div class="flex items-center gap-1.5 border-l border-brand-700 pl-3" aria-label="Language switcher">
                    <a href="{{ route('locale.switch', 'en') }}" class="rounded px-1.5 py-0.5 {{ app()->getLocale() === 'en' ? 'bg-brand-700 font-bold text-white' : 'hover:text-white' }}">EN</a>
                    <a href="{{ route('locale.switch', 'ne') }}" class="rounded px-1.5 py-0.5 {{ app()->getLocale() === 'ne' ? 'bg-brand-700 font-bold text-white' : 'hover:text-white' }}" lang="ne">नेपाली</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Main header --}}
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 shadow-sm backdrop-blur" x-data="{ mobileMenu: false, searchOpen: false }">
        <div class="container-page flex items-center justify-between gap-1 py-3.5 sm:gap-4">
            <div class="flex items-center gap-3">
                <button type="button" @click="mobileMenu = !mobileMenu" class="rounded-lg p-2 text-slate-700 hover:bg-slate-100 lg:hidden" aria-label="Toggle navigation menu" :aria-expanded="mobileMenu.toString()">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <a href="{{ $link('home') }}" class="flex items-center gap-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-600">
                    <x-application-logo class="h-9 w-9 shrink-0 sm:h-11 sm:w-11" />
                    <span>
                        <span class="block text-base font-extrabold leading-tight min-[400px]:text-xl tracking-tight text-brand-800 sm:text-2xl">{{ $storeName }}</span>
                        <span class="hidden text-[11px] font-semibold uppercase tracking-wider text-emerald-700 sm:block">मेरो बजार</span>
                    </span>
                </a>
            </div>

            <form action="{{ $link(Route::has('search') ? 'search' : 'shop.index') }}" method="GET" class="hidden max-w-xl flex-1 lg:flex" role="search">
                <label for="header-search" class="sr-only">Search products</label>
                <div class="flex w-full overflow-hidden rounded-xl border border-slate-300 bg-slate-50 focus-within:border-brand-600 focus-within:bg-white focus-within:ring-2 focus-within:ring-brand-100">
                    <input id="header-search" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search products, brands, categories...') }}" class="w-full border-0 bg-transparent px-4 py-2.5 text-sm focus:ring-0" maxlength="120">
                    <button type="submit" class="bg-brand-700 px-5 text-sm font-semibold text-white transition hover:bg-brand-800" aria-label="Submit search">Search</button>
                </div>
            </form>

            <nav class="flex shrink-0 items-center sm:gap-2 [&>.btn-ghost]:px-2 sm:[&>.btn-ghost]:px-3" aria-label="Quick actions">
                <a href="{{ $link('shop.index') }}" class="btn-ghost hidden md:inline-flex" title="Shop all products">
                    <span>{{ __('Shop') }}</span>
                </a>

                @if (Route::has('wishlist.index'))
                    <a href="{{ route('wishlist.index') }}" class="btn-ghost relative" aria-label="Wishlist ({{ $wishlistCount }} items)">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                        @if ($wishlistCount > 0)
                            <span class="absolute -right-0.5 -top-0.5 inline-flex min-w-[18px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">{{ $wishlistCount }}</span>
                        @endif
                    </a>
                @endif

                <a href="{{ $link('cart.index') }}" class="btn-ghost relative" aria-label="Shopping cart ({{ $cartCount }} items)">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
                    @if ($cartCount > 0)
                        <span class="absolute -right-0.5 -top-0.5 inline-flex min-w-[18px] items-center justify-center rounded-full bg-brand-600 px-1 text-[10px] font-bold text-white">{{ $cartCount }}</span>
                    @endif
                </a>

                @auth
                    <x-notification-bell :unread="$unreadNotifications" :history-url="route('notifications.index')" />

                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = !open" aria-label="Account menu" class="flex items-center gap-2 rounded-lg p-1 text-sm sm:px-2.5 sm:py-2 font-medium text-slate-700 hover:bg-slate-100" :aria-expanded="open.toString()" aria-haspopup="true">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="hidden max-w-[100px] truncate lg:inline">{{ Str::before(auth()->user()->name, ' ') }}</span>
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="absolute right-0 mt-2 w-56 overflow-hidden rounded-xl border border-slate-200 bg-white py-1.5 shadow-xl" style="display: none;" role="menu">
                            <div class="border-b border-slate-100 px-4 py-2.5">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                            </div>
                            @if (auth()->user()->isAdmin() && Route::has('admin.dashboard'))
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-50" role="menuitem">Admin Panel</a>
                            @endif
                            @if (Route::has('dashboard'))
                                <a href="{{ route('dashboard') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50" role="menuitem">My Dashboard</a>
                            @endif
                            @if (Route::has('account.orders.index'))
                                <a href="{{ route('account.orders.index') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50" role="menuitem">My Orders</a>
                            @endif
                            <a href="{{ route('notifications.index') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50" role="menuitem">Notifications</a>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50" role="menuitem">Profile Settings</a>
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 mt-1 pt-1">
                                @csrf
                                <button type="submit" class="block w-full px-4 py-2 text-left text-sm font-medium text-rose-600 hover:bg-rose-50" role="menuitem">Log Out</button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="hidden items-center gap-1.5 sm:flex">
                        <a href="{{ route('login') }}" class="btn-ghost">{{ __('Log in') }}</a>
                        <a href="{{ route('register') }}" class="btn-primary btn-sm">{{ __('Register') }}</a>
                    </div>
                @endauth
            </nav>
        </div>

        {{-- Mobile search --}}
        <div class="border-t border-slate-100 px-4 py-2.5 sm:px-6 lg:hidden">
            <form action="{{ $link(Route::has('search') ? 'search' : 'shop.index') }}" method="GET" class="flex overflow-hidden rounded-lg border border-slate-300" role="search">
                <label for="mobile-header-search" class="sr-only">Search products</label>
                <input id="mobile-header-search" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search products...') }}" class="w-full border-0 py-2 text-sm focus:ring-0" maxlength="120">
                <button type="submit" class="bg-brand-700 px-4 text-xs font-semibold text-white">Search</button>
            </form>
        </div>

        {{-- Category navigation bar --}}
        <nav class="hidden border-t border-slate-100 bg-white lg:block" aria-label="Product categories">
            <div class="container-page flex items-center gap-1 overflow-x-auto py-1.5">
                <a href="{{ $link('categories.index') }}" class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs font-bold uppercase tracking-wide text-brand-700 hover:bg-brand-50">All Categories</a>
                @foreach ($navCategories->take(6) as $category)
                    <a href="{{ safe_route('categories.show', $category->slug) }}" class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 hover:text-brand-700">{{ $category->name }}</a>
                @endforeach
                @if (Route::has('brands.index'))
                    <span class="mx-1 h-4 w-px bg-slate-200" aria-hidden="true"></span>
                    <a href="{{ route('brands.index') }}" class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Brands</a>
                @endif
                @if (Route::has('blog.index'))
                    <a href="{{ route('blog.index') }}" class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Blog</a>
                @endif
            </div>
        </nav>

        {{-- Mobile drawer --}}
        <div x-show="mobileMenu" x-cloak x-transition class="border-t border-slate-200 bg-white lg:hidden" style="display: none;">
            <div class="max-h-[70vh] overflow-y-auto px-4 py-4">
                <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-400">Browse Categories</p>
                <div class="grid grid-cols-2 gap-1.5">
                    <a href="{{ $link('categories.index') }}" class="rounded-lg bg-brand-50 px-3 py-2 text-xs font-semibold text-brand-800">All Categories</a>
                    @foreach ($navCategories as $category)
                        <a href="{{ safe_route('categories.show', $category->slug) }}" class="rounded-lg bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">{{ $category->name }}</a>
                    @endforeach
                </div>
                <div class="mt-4 space-y-1 border-t border-slate-100 pt-3">
                    @if (Route::has('shop.index'))<a href="{{ route('shop.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Shop All Products</a>@endif
                    @if (Route::has('brands.index'))<a href="{{ route('brands.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Brands</a>@endif
                    @if (Route::has('blog.index'))<a href="{{ route('blog.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Blog &amp; News</a>@endif
                    @if (Route::has('about'))<a href="{{ route('about') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">About Us</a>@endif
                    @if (Route::has('contact'))<a href="{{ route('contact') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Contact Us</a>@endif
                    @if (Route::has('order-tracking'))<a href="{{ route('order-tracking') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Track Your Order</a>@endif
                    @guest
                        <div class="flex gap-2 pt-2">
                            <a href="{{ route('login') }}" class="btn-outline flex-1 btn-sm">Log in</a>
                            <a href="{{ route('register') }}" class="btn-primary flex-1 btn-sm">Register</a>
                        </div>
                    @endguest
                </div>
            </div>
        </div>
    </header>

    {{-- Flash & validation messages --}}
    <div class="container-page mt-4 space-y-2 empty:mt-0" aria-live="polite">
        @foreach ([
            'status' => ['box' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'btn' => 'text-emerald-500 hover:text-emerald-700'],
            'success' => ['box' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'btn' => 'text-emerald-500 hover:text-emerald-700'],
            'error' => ['box' => 'border-rose-200 bg-rose-50 text-rose-800', 'btn' => 'text-rose-500 hover:text-rose-700'],
            'warning' => ['box' => 'border-amber-200 bg-amber-50 text-amber-800', 'btn' => 'text-amber-500 hover:text-amber-700'],
            'info' => ['box' => 'border-blue-200 bg-blue-50 text-blue-800', 'btn' => 'text-blue-500 hover:text-blue-700'],
        ] as $key => $styles)
            @if (session($key))
                <div x-data="{ show: true }" x-show="show" class="flex items-start justify-between gap-4 rounded-xl border px-4 py-3 text-sm {{ $styles['box'] }}" role="{{ in_array($key, ['error', 'warning']) ? 'alert' : 'status' }}">
                    <span>{{ session($key) }}</span>
                    <button type="button" @click="show = false" class="{{ $styles['btn'] }}" aria-label="Dismiss message">&times;</button>
                </div>
            @endif
        @endforeach
        @if (isset($errors) && $errors->any() && ! $errors->hasBag('userDeletion'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <p class="font-semibold">Please check the following:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    @isset($header)
        <div class="border-b border-slate-200 bg-white">
            <div class="container-page py-5">{{ $header }}</div>
        </div>
    @endisset

    <main id="main-content" class="flex-1 pb-12">
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="border-t border-slate-800 bg-slate-900 text-slate-300">
        <div class="container-page grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <x-application-logo class="h-10 w-10" />
                    <div>
                        <p class="text-lg font-bold text-white">{{ $storeName }}</p>
                        <p class="text-xs text-emerald-400">मेरो बजार &middot; {{ $storeTagline }}</p>
                    </div>
                </div>
                <p class="mt-4 text-sm leading-relaxed text-slate-400">Genuine products, delivered to all 7 provinces of Nepal.</p>
                @if ($paymentNames->isNotEmpty())
                    <ul class="mt-4 flex flex-wrap gap-2" aria-label="Accepted payment methods">
                        @foreach ($paymentNames as $paymentName)
                            <li class="rounded-md bg-slate-800 px-2.5 py-1 text-xs font-bold text-slate-200 ring-1 ring-slate-700">{{ $paymentName }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div>
                <h3 class="text-sm font-semibold uppercase tracking-wider text-white">Shop</h3>
                <ul class="mt-4 space-y-2 text-sm">
                    <li><a href="{{ $link('shop.index') }}" class="hover:text-white">All Products</a></li>
                    <li><a href="{{ $link('categories.index') }}" class="hover:text-white">Categories</a></li>
                    <li><a href="{{ $link('brands.index') }}" class="hover:text-white">Brands</a></li>
                    <li><a href="{{ $link('blog.index') }}" class="hover:text-white">Blog &amp; Articles</a></li>
                    <li><a href="{{ $link('cart.index') }}" class="hover:text-white">Shopping Cart</a></li>
                </ul>
            </div>

            <div>
                <h3 class="text-sm font-semibold uppercase tracking-wider text-white">Customer Care</h3>
                <ul class="mt-4 space-y-2 text-sm">
                    <li><a href="{{ $link('about') }}" class="hover:text-white">About Mero Bazaar</a></li>
                    <li><a href="{{ $link('contact') }}" class="hover:text-white">Contact Us</a></li>
                    <li><a href="{{ $link('faq') }}" class="hover:text-white">FAQs</a></li>
                    <li><a href="{{ $link('shipping-policy') }}" class="hover:text-white">Shipping Policy</a></li>
                    <li><a href="{{ $link('return-policy') }}" class="hover:text-white">Return &amp; Refund Policy</a></li>
                    <li><a href="{{ $link('privacy') }}" class="hover:text-white">Privacy Policy</a></li>
                    <li><a href="{{ $link('terms') }}" class="hover:text-white">Terms &amp; Conditions</a></li>
                </ul>
            </div>

            <div>
                <h3 class="text-sm font-semibold uppercase tracking-wider text-white">Get in Touch</h3>
                <address class="mt-4 space-y-2 text-sm not-italic text-slate-400">
                    <p>{{ setting('store_address', 'New Road, Kathmandu, Nepal') }}</p>
                    <p>Phone: <a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) setting('store_phone', '+977-1-5970123')) }}" class="hover:text-white">{{ setting('store_phone', '+977-1-5970123') }}</a></p>
                    <p>Email: <a href="mailto:{{ setting('store_email', 'support@merobazaar.com.np') }}" class="hover:text-white">{{ setting('store_email', 'support@merobazaar.com.np') }}</a></p>
                    <p class="text-xs text-slate-500">Sun–Fri, 9:00 AM – 7:00 PM (Nepal Time)</p>
                </address>
                <ul class="mt-4 flex flex-wrap gap-4 text-sm">
                    @foreach (['Facebook' => 'facebook_url', 'Instagram' => 'instagram_url', 'TikTok' => 'tiktok_url', 'YouTube' => 'youtube_url'] as $network => $socialKey)
                        @if (setting($socialKey))<li><a href="{{ setting($socialKey) }}" rel="noopener" target="_blank" class="hover:text-white">{{ $network }}</a></li>@endif
                    @endforeach
                </ul>
                @if (Route::has('newsletter.subscribe'))
                    <form action="{{ route('newsletter.subscribe') }}" method="POST" class="mt-4">
                        @csrf
                        <label for="footer-newsletter-email" class="mb-1.5 block text-xs font-semibold text-slate-300">Subscribe for deals</label>
                        <div class="flex overflow-hidden rounded-lg bg-slate-800 ring-1 ring-slate-700 focus-within:ring-brand-500">
                            <input id="footer-newsletter-email" type="email" name="email" required placeholder="you@example.com" class="w-full border-0 bg-transparent px-3 py-2 text-xs text-white placeholder-slate-400 focus:ring-0" maxlength="190">
                            <button type="submit" class="bg-brand-600 px-3 text-xs font-semibold text-white hover:bg-brand-500">Join</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
        <div class="border-t border-slate-800 py-4">
            <div class="container-page flex flex-col items-center justify-between gap-2 text-xs text-slate-400 sm:flex-row">
                <p>&copy; {{ date('Y') }} Mero Bazaar (मेरो बजार). All rights reserved. Prices in NPR (रू).</p>
                <a href="{{ url('/sitemap.xml') }}" class="hover:text-white">Sitemap</a>
            </div>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
