<x-store-layout title="Frequently asked questions" meta-description="Answers about ordering, delivery, payments and returns at Mero Bazaar." :json-ld="['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $groups->flatten()->map(fn ($faq) => ['@type' => 'Question', 'name' => $faq->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($faq->answer)]])->all()]">
    <div class="container-page max-w-3xl pt-6">
        <x-breadcrumbs :items="['FAQ' => null]" /><h1 class="mt-4 text-3xl font-extrabold tracking-tight">Frequently asked questions</h1>
        @forelse ($groups as $group => $faqs)
            <section class="mt-8"><h2 class="text-lg font-bold">{{ $group }}</h2><div class="card mt-3 divide-y divide-slate-100">@foreach ($faqs as $faq)<details class="group px-5 py-4"><summary class="cursor-pointer font-semibold text-slate-900">{{ $faq->question }}</summary><p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $faq->answer }}</p></details>@endforeach</div></section>
        @empty
            <x-empty-state class="mt-6" title="No questions yet" />
        @endforelse
        <p class="mt-8 text-sm text-slate-700">Still need help? <a href="{{ route('contact') }}" class="font-semibold text-brand-700 hover:underline">Contact us</a>.</p>
    </div>
</x-store-layout>
