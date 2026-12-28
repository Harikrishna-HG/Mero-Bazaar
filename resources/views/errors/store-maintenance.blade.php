<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $storeName ?? 'Mero Bazaar' }} - Brief Maintenance</title>
    <meta name="robots" content="noindex">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 px-4 font-sans text-slate-900">
    <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-lg">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-brand-50 text-brand-700">
            <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437l1.745-1.437m6.615 8.206L15.75 15.75"/>
            </svg>
        </div>
        <p class="mt-5 text-xs font-bold uppercase tracking-widest text-brand-700">मेरो बजार &middot; Scheduled Maintenance</p>
        <h1 class="mt-2 text-2xl font-extrabold text-slate-900">{{ $storeName ?? 'Mero Bazaar' }} is briefly under maintenance</h1>
        <p class="mt-3 text-sm leading-relaxed text-slate-600">We are making a few improvements to serve you better. Please check back in a few minutes.</p>
        <div class="mt-6 rounded-xl bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900 ring-1 ring-amber-200">
            If you already completed an eSewa or Khalti payment, do not worry - payment callbacks and verification are still active, and you can check your payment status once maintenance ends.
        </div>
        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ url()->current() }}" class="btn-primary">Refresh page</a>
            <a href="{{ url('/admin') }}" class="btn-outline">Admin login</a>
        </div>
    </div>
</body>
</html>
