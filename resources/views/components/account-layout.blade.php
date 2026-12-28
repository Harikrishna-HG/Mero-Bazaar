@props(['title' => null])

@php
    $link = fn (string $name, mixed $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : url('/');
@endphp

<x-store-layout :title="$title ?: 'My Account'">
    <div class="container-page pt-6">
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-xs text-slate-500" aria-label="Breadcrumb">
            <a href="{{ $link('home') }}" class="hover:text-brand-700">Home</a>
            <span aria-hidden="true">/</span>
            <span class="font-medium text-slate-700">My Account</span>
        </nav>

        <div class="grid gap-6 lg:grid-cols-[250px_minmax(0,1fr)]">
            <aside class="lg:sticky lg:top-28 lg:self-start">
                <div class="card overflow-hidden p-3">
                    <div class="mb-2 border-b border-slate-100 px-3 pb-3 pt-1">
                        <p class="truncate text-sm font-bold text-slate-900">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                    </div>
                    <nav class="space-y-1" aria-label="Account navigation">
                        @if (\Illuminate\Support\Facades\Route::has('dashboard'))
                            <a href="{{ route('dashboard') }}" class="nav-pill {{ request()->routeIs('dashboard') ? 'nav-pill-active' : '' }}">Dashboard</a>
                        @endif
                        @if (\Illuminate\Support\Facades\Route::has('account.orders.index'))
                            <a href="{{ route('account.orders.index') }}" class="nav-pill {{ request()->routeIs('account.orders.*') ? 'nav-pill-active' : '' }}">My Orders</a>
                        @endif
                        @if (\Illuminate\Support\Facades\Route::has('account.returns.index'))
                            <a href="{{ route('account.returns.index') }}" class="nav-pill {{ request()->routeIs('account.returns.*') ? 'nav-pill-active' : '' }}">Returns &amp; Refunds</a>
                        @endif
                        @if (\Illuminate\Support\Facades\Route::has('account.addresses.index'))
                            <a href="{{ route('account.addresses.index') }}" class="nav-pill {{ request()->routeIs('account.addresses.*') ? 'nav-pill-active' : '' }}">Saved Addresses</a>
                        @endif
                        @if (\Illuminate\Support\Facades\Route::has('account.reviews.index'))
                            <a href="{{ route('account.reviews.index') }}" class="nav-pill {{ request()->routeIs('account.reviews.*') ? 'nav-pill-active' : '' }}">My Reviews</a>
                        @endif
                        @if (\Illuminate\Support\Facades\Route::has('wishlist.index'))
                            <a href="{{ route('wishlist.index') }}" class="nav-pill {{ request()->routeIs('wishlist.*') ? 'nav-pill-active' : '' }}">My Wishlist</a>
                        @endif
                        <a href="{{ route('notifications.index') }}" class="nav-pill {{ request()->routeIs('notifications.index') ? 'nav-pill-active' : '' }}">Notifications</a>
                        <a href="{{ route('notifications.preferences') }}" class="nav-pill {{ request()->routeIs('notifications.preferences') ? 'nav-pill-active' : '' }}">Notification Preferences</a>
                        @if (\Illuminate\Support\Facades\Route::has('account.sessions.index'))
                            <a href="{{ route('account.sessions.index') }}" class="nav-pill {{ request()->routeIs('account.sessions.*') ? 'nav-pill-active' : '' }}">Active Sessions</a>
                        @endif
                        <a href="{{ route('profile.edit') }}" class="nav-pill {{ request()->routeIs('profile.*') ? 'nav-pill-active' : '' }}">Profile Settings</a>
                    </nav>
                </div>
            </aside>

            <section class="min-w-0">
                {{ $slot }}
            </section>
        </div>
    </div>
</x-store-layout>
