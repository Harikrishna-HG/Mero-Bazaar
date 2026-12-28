<nav x-data="{ open: false }" class="border-b border-slate-200 bg-white shadow-sm">
    <div class="container-page">
        <div class="flex h-16 items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <a href="{{ url('/') }}" class="flex items-center gap-2">
                    <x-application-logo class="h-9 w-9 fill-current text-brand-700" />
                    <span class="text-lg font-extrabold text-brand-800">Mero Bazaar</span>
                </a>
            </div>

            <div class="hidden items-center gap-3 sm:flex sm:ms-6">
                @auth
                    <span class="text-sm text-slate-600">{{ auth()->user()->name }}</span>
                    <a href="{{ route('profile.edit') }}" class="btn-outline btn-sm">{{ __('Profile') }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-primary btn-sm">{{ __('Log Out') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn-ghost btn-sm">{{ __('Log in') }}</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="btn-primary btn-sm">{{ __('Register') }}</a>
                    @endif
                @endauth
            </div>

            <button type="button" @click="open = !open" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 sm:hidden" aria-label="Toggle menu" :aria-expanded="open.toString()">
                <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
    </div>

    <div x-show="open" x-cloak class="border-t border-slate-200 px-4 pb-4 pt-3 sm:hidden" style="display: none;">
        @auth
            <div class="mb-3">
                <p class="text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                <p class="text-xs text-slate-500">{{ auth()->user()->email }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('profile.edit') }}" class="btn-outline btn-sm">{{ __('Profile') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-primary btn-sm">{{ __('Log Out') }}</button>
                </form>
            </div>
        @else
            <div class="flex gap-2">
                <a href="{{ route('login') }}" class="btn-outline btn-sm flex-1">{{ __('Log in') }}</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="btn-primary btn-sm flex-1">{{ __('Register') }}</a>
                @endif
            </div>
        @endauth
    </div>
</nav>
