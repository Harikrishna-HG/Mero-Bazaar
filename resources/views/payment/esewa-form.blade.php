<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Redirecting to eSewa - Mero Bazaar</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-emerald-50 px-4 font-sans">
    <div class="w-full max-w-md rounded-2xl border border-emerald-200 bg-white p-8 text-center shadow-xl">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-600 text-2xl font-extrabold text-white">e</div>
        <h1 class="mt-5 text-xl font-extrabold text-slate-900">Redirecting to eSewa...</h1>
        <p class="mt-2 text-sm text-slate-600">Order <strong>{{ $order->order_number }}</strong></p>
        <p class="mt-1 text-lg font-bold text-emerald-700">{{ money((int) $order->total_amount) }}</p>
        <p class="mt-4 text-xs leading-relaxed text-slate-500">You are leaving Mero Bazaar for the secure eSewa payment page. Do not close this window until eSewa redirects you back.</p>

        <form id="esewa-payment-form" method="POST" action="{{ $action }}" class="mt-6">
            @foreach ($fields as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ is_scalar($value) ? $value : '' }}">
            @endforeach
            <noscript>
                <p class="mb-3 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">JavaScript is disabled. Click the button below to continue to eSewa.</p>
            </noscript>
            <button type="submit" class="btn-success w-full">Continue to eSewa Securely</button>
        </form>

        <a href="{{ route('payment.show', $order->order_number) }}" class="mt-4 inline-block text-xs font-medium text-slate-500 hover:text-brand-700">Cancel and return to order payment options</a>
    </div>

    <script>
        (function () {
            var form = document.getElementById('esewa-payment-form');
            if (form) {
                window.addEventListener('load', function () {
                    form.submit();
                });
            }
        })();
    </script>
</body>
</html>
