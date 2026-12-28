<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $attributes->get('title', 'Account') }} | {{ setting('store_name', 'Mero Bazaar') }}</title>
        <meta name="robots" content="noindex,nofollow">
        @if (setting('store_favicon'))<link rel="icon" href="{{ Storage::disk('public')->url(setting('store_favicon')) }}">@else<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'%3E%3Crect width='48' height='48' rx='11' fill='%231e40af'/%3E%3Cpath d='M13 23h22l-1.8 14.5a2.5 2.5 0 01-2.5 2.5H17.3a2.5 2.5 0 01-2.5-2.5z' fill='%2310b981'/%3E%3C/svg%3E">@endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gradient-to-br from-brand-50 via-white to-emerald-50 text-slate-900 antialiased">
        <div class="flex min-h-screen flex-col justify-center px-4 py-10 sm:px-6 lg:px-8">
            <div class="mx-auto mb-6 flex flex-col items-center text-center">
                <a href="{{ url('/') }}" class="flex items-center gap-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-600">
                    <x-application-logo class="h-14 w-14" />
                    <div class="text-left">
                        <span class="block text-2xl font-extrabold tracking-tight text-brand-900">Mero Bazaar</span>
                        <span class="block text-sm font-medium text-brand-700">मेरो बजार &middot; Your Market, Your Choice</span>
                    </div>
                </a>
            </div>

            <div class="mx-auto w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-lg sm:p-8">
                @if (session('status'))
                    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                        {{ session('status') }}
                    </div>
                @endif
                {{ $slot }}
            </div>

            <div class="mx-auto mt-6 flex flex-wrap items-center justify-center gap-4 text-xs text-slate-500">
                <a href="{{ url('/') }}" class="hover:text-brand-700">&larr; Back to Mero Bazaar</a>
                <a href="{{ route('locale.switch', 'en') }}" class="hover:text-brand-700">English</a>
                <a href="{{ route('locale.switch', 'ne') }}" class="hover:text-brand-700">नेपाली</a>
            </div>
        </div>
    </body>
</html>
