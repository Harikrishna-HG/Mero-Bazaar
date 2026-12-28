@php
    $jsonLd = [
        '@context' => 'https://schema.org', '@type' => 'Product',
        'name' => $product->name, 'sku' => $product->sku, 'description' => $product->metaDescription(),
        'image' => $product->images->map->url()->all(),
        'offers' => ['@type' => 'Offer', 'url' => $product->url(), 'priceCurrency' => 'NPR', 'price' => money_input($product->price()), 'availability' => 'https://schema.org/'.($product->isInStock() ? 'InStock' : 'OutOfStock')],
    ];
    if ($product->brand) { $jsonLd['brand'] = ['@type' => 'Brand', 'name' => $product->brand->name]; }
    if ($product->rating_count > 0) { $jsonLd['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => (string) $product->rating_avg, 'reviewCount' => $product->rating_count]; }
    $gallery = $product->images->map(fn ($image) => ['url' => $image->url(), 'alt' => $image->alt_text ?: $product->name])->values();
    if ($gallery->isEmpty()) { $gallery = collect([['url' => asset('images/placeholder.svg'), 'alt' => $product->name]]); }
@endphp

<x-store-layout :title="$product->metaTitle()" :meta-description="$product->metaDescription()" :og-image="$product->imageUrl()" og-type="product" :json-ld="$jsonLd">
    <div class="container-page pt-6">
        <x-breadcrumbs :items="[$product->category->name => $product->category->url(), $product->name => null]" />

        <div class="mt-5 grid gap-8 lg:grid-cols-2" x-data="productPage(@js($gallery), @js($variantOptions))">
            <div>
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <img src="{{ $gallery[0]['url'] }}" :src="images[active].url" :alt="images[active].alt" alt="{{ $gallery[0]['alt'] }}" width="800" height="800" class="aspect-square w-full object-cover">
                </div>
                @if ($gallery->count() > 1)
                    <div class="mt-3 flex gap-2 overflow-x-auto pb-1">
                        @foreach ($gallery as $image)
                            <button type="button" @click="active = {{ $loop->index }}" class="h-20 w-20 shrink-0 overflow-hidden rounded-lg border-2" :class="active === {{ $loop->index }} ? 'border-brand-600' : 'border-transparent'" aria-label="Show image {{ $loop->iteration }}">
                                <img src="{{ $image['url'] }}" alt="" loading="lazy" class="h-full w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                @if ($product->brand)<a href="{{ $product->brand->url() }}" class="text-sm font-semibold text-brand-700 hover:underline">{{ $product->brand->name }}</a>@endif
                <h1 class="mt-1 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-3xl">{{ $product->name }}</h1>
                <a href="#reviews" class="mt-2 inline-flex items-center gap-2 text-sm text-slate-600 hover:text-brand-700">
                    <x-stars :rating="$product->rating_avg" /> {{ $product->rating_count ? number_format($product->rating_avg, 1).' ('.$product->rating_count.' '.Str::plural('review', $product->rating_count).')' : 'No reviews yet' }}
                </a>
                <div class="mt-4 flex flex-wrap items-baseline gap-3">
                    <span class="text-3xl font-extrabold text-slate-900" x-text="variant?.price ?? $el.textContent">{{ money($product->price()) }}</span>
                    @if ($product->comparePrice() > $product->price())
                        <span class="text-base text-slate-500 line-through" x-show="! variant || variant.compare" x-text="variant?.compare ?? $el.textContent">{{ money($product->comparePrice()) }}</span>
                        <span class="badge bg-rose-100 text-rose-800" x-show="! variant">Save {{ $product->discountPercent() }}%</span>
                    @endif
                </div>
                @if ($product->short_description)<p class="mt-4 leading-relaxed text-slate-700">{{ $product->short_description }}</p>@endif

                <form method="POST" action="{{ route('cart.store') }}" class="mt-6 space-y-5" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    @if ($product->has_variants)
                        <fieldset>
                            <legend class="label">Choose an option</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($variantOptions as $option)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="variant_id" value="{{ $option['id'] }}" required class="peer sr-only" x-model.number="selected" @disabled($option['stock'] < 1)>
                                        <span class="block rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-800 peer-checked:border-brand-700 peer-checked:bg-brand-50 peer-checked:text-brand-900 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-600 peer-disabled:cursor-not-allowed peer-disabled:text-slate-400 peer-disabled:line-through">{{ $option['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    <p class="text-sm" role="status">
                        @if (! $product->isInStock())
                            <span class="font-semibold text-rose-700">Out of stock</span>
                        @else
                            <span x-show="! variant" class="font-semibold text-emerald-700">{{ $product->isLowStock() ? 'Only '.$product->stock_quantity.' left' : 'In stock' }}</span>
                            <span x-show="variant" x-cloak class="font-semibold text-emerald-700" x-text="variant && variant.stock <= 5 ? `Only ${variant.stock} left` : 'In stock'"></span>
                        @endif
                        <span class="ml-2 text-slate-500">SKU: <span x-text="variant?.sku ?? $el.textContent">{{ $product->sku }}</span></span>
                    </p>

                    @if ($product->isInStock())
                        <div class="flex flex-wrap items-end gap-3">
                            <div class="w-24"><label for="quantity" class="label">Quantity</label><input id="quantity" type="number" name="quantity" value="1" min="1" :max="Math.min(variant?.stock ?? {{ (int) $product->stock_quantity }}, 99)" max="{{ min(99, $product->stock_quantity) }}" required></div>
                            <button class="btn-primary btn-lg flex-1 whitespace-nowrap px-4 sm:flex-none sm:px-6" :disabled="busy">Add to cart</button>
                            <button name="buy_now" value="1" class="btn-accent btn-lg flex-1 sm:flex-none">Buy now</button>
                        </div>
                    @endif
                </form>

                @auth
                    <form method="POST" action="{{ $inWishlist ? route('wishlist.destroy', $product) : route('wishlist.store', $product) }}" class="mt-3">
                        @csrf @if ($inWishlist) @method('DELETE') @endif
                        <button class="btn-ghost -ml-3">{{ $inWishlist ? 'Remove from wishlist' : 'Save to wishlist' }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn-ghost -ml-3 mt-3">Log in to save to wishlist</a>
                @endauth

                <ul class="mt-5 space-y-1.5 border-t border-slate-200 pt-5 text-sm text-slate-600">
                    <li>Delivery to all 7 provinces. <a href="{{ route('shipping-policy') }}" class="text-brand-700 hover:underline">Rates and times</a></li>
                    <li>{{ settings()->integer('return_window_days', 7) }}-day returns on eligible items. <a href="{{ route('return-policy') }}" class="text-brand-700 hover:underline">Return policy</a></li>
                </ul>
            </div>
        </div>

        <div class="mt-12 grid gap-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <section aria-labelledby="description-heading">
                <h2 id="description-heading" class="text-xl font-bold">Description</h2>
                <div class="rich-text mt-3">{!! $product->cleanDescription() !!}</div>
            </section>
            @if ($product->specifications || $product->weight_grams || $product->dimensions)
                <section aria-labelledby="specs-heading">
                    <h2 id="specs-heading" class="text-xl font-bold">Specifications</h2>
                    <dl class="mt-3 divide-y divide-slate-200 border-y border-slate-200 text-sm">
                        @foreach ($product->specifications ?? [] as $label => $value)
                            <div class="grid grid-cols-2 gap-3 py-2.5"><dt class="text-slate-500">{{ $label }}</dt><dd class="font-medium text-slate-900">{{ $value }}</dd></div>
                        @endforeach
                        @if ($product->weight_grams)<div class="grid grid-cols-2 gap-3 py-2.5"><dt class="text-slate-500">Weight</dt><dd class="font-medium text-slate-900">{{ number_format($product->weight_grams) }} g</dd></div>@endif
                        @if ($product->dimensions)<div class="grid grid-cols-2 gap-3 py-2.5"><dt class="text-slate-500">Dimensions</dt><dd class="font-medium text-slate-900">{{ implode(' × ', array_filter($product->dimensions, 'is_scalar')) }} cm</dd></div>@endif
                    </dl>
                </section>
            @endif
        </div>

        <section id="reviews" class="mt-12 scroll-mt-32" aria-labelledby="reviews-heading">
            <h2 id="reviews-heading" class="text-xl font-bold">Customer reviews</h2>
            <div class="mt-4 grid gap-8 lg:grid-cols-[280px_minmax(0,1fr)]">
                <div>
                    @if ($product->rating_count > 0)
                        <p class="text-4xl font-extrabold">{{ number_format($product->rating_avg, 1) }}</p>
                        <x-stars :rating="$product->rating_avg" />
                        <ul class="mt-3 space-y-1.5 text-xs text-slate-600">
                            @for ($star = 5; $star >= 1; $star--)
                                <li class="flex items-center gap-2"><span class="w-12">{{ $star }} star</span><span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-200"><span class="block h-full bg-amber-500" style="width: {{ intdiv(($ratingBreakdown[$star] ?? 0) * 100, max(1, $ratingBreakdown->sum())) }}%"></span></span><span class="w-6 text-right">{{ $ratingBreakdown[$star] ?? 0 }}</span></li>
                            @endfor
                        </ul>
                    @endif
                    @if ($canReview)
                        <form method="POST" action="{{ route('account.reviews.store', $product) }}" class="card mt-5 space-y-4 p-5">
                            @csrf
                            <h3 class="font-bold">Review this product</h3>
                            <x-form.select name="rating" label="Rating" :options="[5 => '5 – Excellent', 4 => '4 – Good', 3 => '3 – Average', 2 => '2 – Poor', 1 => '1 – Very poor']" placeholder="Choose a rating" required />
                            <x-form.input name="title" label="Title (optional)" maxlength="120" />
                            <x-form.textarea name="comment" label="Your review" required minlength="10" maxlength="2000" />
                            <button class="btn-primary w-full">Submit review</button>
                        </form>
                    @else
                        <p class="mt-4 text-sm text-slate-600">You can review this product after it has been delivered to you.</p>
                    @endif
                </div>
                <div class="space-y-4">
                    @forelse ($reviews as $review)
                        <article class="border-b border-slate-200 pb-4">
                            <div class="flex flex-wrap items-center gap-2"><x-stars :rating="$review->rating" /><span class="text-sm font-semibold">{{ $review->user?->name }}</span>@if ($review->is_verified_purchase)<span class="badge bg-emerald-100 text-emerald-800">Verified purchase</span>@endif<time class="text-xs text-slate-500" datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('d M Y') }}</time></div>
                            @if ($review->title)<h3 class="mt-2 text-sm font-bold">{{ $review->title }}</h3>@endif
                            <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $review->comment }}</p>
                        </article>
                    @empty
                        <p class="text-sm text-slate-600">There are no reviews for this product yet.</p>
                    @endforelse
                    {{ $reviews->links() }}
                </div>
            </div>
        </section>
    </div>
    <x-product-row id="related" title="You may also like" :products="$related" :url="$product->category->url()" />
</x-store-layout>
