<x-store-layout :json-ld="['@context' => 'https://schema.org', '@type' => 'Store', 'name' => setting('store_name', 'Mero Bazaar'), 'url' => route('home'), 'currenciesAccepted' => 'NPR', 'address' => setting('store_address', 'Kathmandu, Nepal')]">
    <h1 class="sr-only">{{ setting('store_name', 'Mero Bazaar') }} – {{ setting('store_tagline', 'Your Market, Your Choice') }}</h1>

    @if ($heroBanners->isNotEmpty())
        <section class="container-page pt-6" aria-roledescription="carousel" aria-label="Current offers"
            x-data="{ slide: 0, count: {{ $heroBanners->count() }}, timer: null, start() { if (this.count > 1 && ! matchMedia('(prefers-reduced-motion: reduce)').matches) this.timer = setInterval(() => this.slide = (this.slide + 1) % this.count, 6000) }, stop() { clearInterval(this.timer) } }"
            x-init="start()" @mouseenter="stop()" @mouseleave="start()" @focusin="stop()">
            <div class="relative overflow-hidden rounded-2xl bg-brand-900">
                @foreach ($heroBanners as $banner)
                    <div x-show="slide === {{ $loop->index }}" x-transition.opacity.duration.500ms @unless ($loop->first) x-cloak @endunless class="relative">
                        <picture>
                            <source media="(max-width: 640px)" srcset="{{ $banner->mobileImageUrl() }}">
                            <img src="{{ $banner->imageUrl() }}" alt="" width="1600" height="600" class="absolute inset-0 h-full w-full object-cover opacity-30" @unless ($loop->first) loading="lazy" @endunless>
                        </picture>
                        <div class="relative flex min-h-[340px] max-w-2xl flex-col justify-center px-6 py-12 text-white sm:min-h-[420px] sm:px-12">
                            @if ($banner->badge_text)<p class="mb-4 w-fit rounded-md bg-accent-500 px-3 py-1 text-xs font-bold text-slate-900">{{ $banner->badge_text }}</p>@endif
                            <h2 class="text-3xl font-extrabold leading-tight sm:text-5xl">{{ $banner->title }}</h2>
                            @if ($banner->subtitle)<p class="mt-3 text-lg font-medium text-brand-100">{{ $banner->subtitle }}</p>@endif
                            @if ($banner->description)<p class="mt-2 text-sm leading-relaxed text-brand-100 sm:text-base">{{ $banner->description }}</p>@endif
                            <div class="mt-7 flex flex-wrap gap-3">
                                @if ($banner->cta_text && $banner->safeCtaUrl($banner->cta_url))
                                    <a href="{{ $banner->safeCtaUrl($banner->cta_url) }}" class="btn-accent btn-lg">{{ $banner->cta_text }}</a>
                                @endif
                                @if ($banner->secondary_cta_text && $banner->safeCtaUrl($banner->secondary_cta_url))
                                    <a href="{{ $banner->safeCtaUrl($banner->secondary_cta_url) }}" class="btn btn-lg border border-white/60 text-white hover:bg-white/10 focus:ring-white">{{ $banner->secondary_cta_text }}</a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
                @if ($heroBanners->count() > 1)
                    <div class="absolute bottom-3 right-4 flex">
                        @foreach ($heroBanners as $banner)
                            <button type="button" @click="slide = {{ $loop->index }}; stop()" class="p-2" aria-label="Show offer {{ $loop->iteration }}" :aria-current="slide === {{ $loop->index }}">
                                <span class="block h-2.5 rounded-full transition-all" :class="slide === {{ $loop->index }} ? 'w-7 bg-white' : 'w-2.5 bg-white/50'"></span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    <section class="container-page mt-6" aria-label="Why shop with us">
        <ul class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-slate-200 bg-slate-200 text-sm lg:grid-cols-4">
            @foreach ([
                ['Free delivery', 'On orders over '.money(settings()->integer('free_shipping_threshold', 500000), false)],
                ['All 7 provinces', 'Tracked delivery across Nepal'],
                ['Pay your way', $paymentNames->join(', ', ' or ') ?: 'Options shown at checkout'],
                [settings()->integer('return_window_days', 7).'-day returns', 'On eligible delivered items'],
            ] as [$heading, $text])
                <li class="bg-white px-4 py-4 sm:px-5"><p class="font-bold text-slate-900">{{ $heading }}</p><p class="mt-0.5 text-xs text-slate-600">{{ $text }}</p></li>
            @endforeach
        </ul>
    </section>

    @if ($categories->isNotEmpty())
        <section class="container-page mt-12" aria-labelledby="home-categories">
            <x-section-heading id="home-categories" title="Shop by category" :url="route('categories.index')" />
            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($categories as $category)
                    <a href="{{ $category->url() }}" class="group flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 transition hover:border-brand-300 hover:shadow-sm">
                        <img src="{{ $category->imageUrl() }}" alt="" loading="lazy" width="56" height="56" class="h-14 w-14 shrink-0 rounded-lg object-cover">
                        <span class="min-w-0"><span class="block text-sm font-semibold leading-snug text-slate-900 group-hover:text-brand-700">{{ $category->name }}</span><span class="text-xs text-slate-500">{{ $category->products_count }} products</span></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <x-product-row id="featured" title="Featured products" :products="$featured" :url="route('shop.index')" />
    <x-product-row id="offers" title="Special offers" :products="$offers->take(4)" :url="route('shop.index', ['offer' => 1])" />

    @if ($promoBanners->isNotEmpty())
        <section class="container-page mt-12 grid gap-4 md:grid-cols-2" aria-label="Promotions">
            @foreach ($promoBanners as $banner)
                <a href="{{ $banner->safeCtaUrl($banner->cta_url) ?? route('shop.index') }}" class="relative overflow-hidden rounded-xl bg-emerald-800 p-8 text-white">
                    <img src="{{ $banner->imageUrl() }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover opacity-30">
                    <span class="relative block text-xl font-bold">{{ $banner->title }}</span>
                    <span class="relative mt-1 block text-sm text-emerald-50">{{ $banner->subtitle }}</span>
                </a>
            @endforeach
        </section>
    @endif

    <x-product-row id="new" title="New arrivals" :products="$newArrivals" :url="route('shop.index', ['sort' => 'newest'])" />
    <x-product-row id="best" title="Best sellers" :products="$bestSellers->take(4)" :url="route('shop.index', ['sort' => 'popular'])" />

    @if ($brands->isNotEmpty())
        <section class="container-page mt-12" aria-labelledby="home-brands">
            <x-section-heading id="home-brands" title="Brands we carry" :url="route('brands.index')" />
            <ul class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
                @foreach ($brands as $brand)
                    <li><a href="{{ $brand->url() }}" class="flex h-16 items-center justify-center rounded-xl border border-slate-200 bg-white px-2 text-center text-sm font-bold text-slate-700 transition hover:border-brand-300 hover:text-brand-700">{{ $brand->name }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($testimonials->isNotEmpty())
        <section class="container-page mt-12" aria-labelledby="home-reviews">
            <x-section-heading id="home-reviews" title="What customers say" />
            <div class="mt-5 grid gap-4 md:grid-cols-3">
                @foreach ($testimonials as $review)
                    <figure class="card flex flex-col p-5">
                        <x-stars :rating="$review->rating" />
                        <blockquote class="mt-3 flex-1 text-sm leading-relaxed text-slate-700">{{ Str::limit($review->comment, 180) }}</blockquote>
                        <figcaption class="mt-4 text-xs text-slate-500"><span class="block text-sm font-semibold text-slate-900">{{ $review->user?->name }}</span>on <a href="{{ $review->product->url() }}" class="text-brand-700 hover:underline">{{ $review->product->name }}</a></figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    <section class="container-page mt-12">
        <div class="grid gap-8 rounded-2xl bg-brand-900 p-6 text-white sm:p-10 lg:grid-cols-2">
            <div>
                <h2 class="text-xl font-bold">Get deals by e-mail</h2>
                <p class="mt-1 text-sm text-brand-100">Festival offers and new arrivals. Unsubscribe at any time.</p>
                <form method="POST" action="{{ route('newsletter.subscribe') }}" class="mt-4 flex flex-col gap-2 sm:flex-row">
                    @csrf
                    <label for="home-newsletter" class="sr-only">E-mail address</label>
                    <input id="home-newsletter" type="email" name="email" required maxlength="190" placeholder="you@example.com" class="flex-1">
                    <button class="btn-accent">Subscribe</button>
                </form>
            </div>
            <div class="border-t border-brand-700 pt-6 lg:border-l lg:border-t-0 lg:pl-10 lg:pt-0">
                <h2 class="text-xl font-bold">Need help with an order?</h2>
                <p class="mt-1 text-sm text-brand-100">Call {{ setting('store_phone', '+977-1-5970123') }} or send us a message.</p>
                <a href="{{ route('contact') }}" class="btn mt-4 border border-white/60 text-white hover:bg-white/10 focus:ring-white">Contact us</a>
            </div>
        </div>
    </section>
</x-store-layout>
