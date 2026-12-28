<x-store-layout title="Contact us" meta-description="Contact the Mero Bazaar support team in Kathmandu.">
    <div class="container-page pt-6">
        <x-breadcrumbs :items="['Contact us' => null]" /><h1 class="mt-4 text-3xl font-extrabold tracking-tight">Contact us</h1>
        <div class="mt-6 grid gap-8 lg:grid-cols-[minmax(0,1fr)_320px]">
            <form method="POST" action="{{ route('contact.store') }}" class="card space-y-4 p-5 sm:p-6">
                @csrf
                <div class="hidden" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="grid gap-4 sm:grid-cols-2"><x-form.input name="name" label="Name" :value="auth()->user()?->name" required maxlength="120" autocomplete="name" /><x-form.input name="email" label="E-mail" type="email" :value="auth()->user()?->email" required maxlength="190" autocomplete="email" /><x-form.input name="phone" label="Phone (optional)" type="tel" :value="auth()->user()?->phone" maxlength="20" autocomplete="tel" /><x-form.input name="subject" label="Subject" required maxlength="190" /></div>
                <x-form.textarea name="message" label="Message" rows="6" required maxlength="3000" /><button class="btn-primary">Send message</button>
            </form>
            <address class="space-y-4 text-sm not-italic text-slate-700"><p><strong class="block text-slate-900">Address</strong>{{ setting('store_address', 'Kathmandu, Nepal') }}</p><p><strong class="block text-slate-900">Phone</strong>{{ setting('store_phone', '') }}</p><p><strong class="block text-slate-900">E-mail</strong><a href="mailto:{{ setting('store_email', '') }}" class="text-brand-700 hover:underline">{{ setting('store_email', '') }}</a></p></address>
        </div>
    </div>
</x-store-layout>
