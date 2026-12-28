@props(['product'])

@php
    $productUrl = \Illuminate\Support\Facades\Route::has('products.show') ? $product->url() : '#';
    $price = (int) $product->price();
    $compare = $product->comparePrice();
    $discount = $product->discountPercent();
    $inStock = $product->isInStock();
    $imgUrl = $product->imageUrl();
@endphp

<article {{ $attributes->merge(['class' => 'group card flex flex-col overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:shadow-md']) }}>
    <a href="{{ $productUrl }}" class="relative block aspect-square overflow-hidden bg-slate-100" aria-label="View {{ $product->name }}">
        <img src="{{ $imgUrl }}"
             alt="{{ $product->name }}"
             loading="lazy"
             width="600"
             height="600"
             class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
        <div class="absolute left-2.5 top-2.5 flex flex-wrap gap-1.5">
            @if ($discount > 0)
                <span class="badge bg-rose-600 text-white">-{{ $discount }}%</span>
            @endif
            @if ($product->is_featured)
                <span class="badge bg-brand-700 text-white">Featured</span>
            @elseif ($product->is_new)
                <span class="badge bg-emerald-600 text-white">New</span>
            @endif
        </div>
    </a>

    <div class="flex flex-1 flex-col p-4">
        @if ($product->relationLoaded('category') && $product->category)
            <a href="{{ \Illuminate\Support\Facades\Route::has('categories.show') ? $product->category->url() : '#' }}" class="text-[11px] font-semibold uppercase tracking-wide text-brand-700 hover:underline">
                {{ $product->category->name }}
            </a>
        @endif

        <h3 class="mt-1 line-clamp-2 text-sm font-semibold text-slate-900">
            <a href="{{ $productUrl }}" class="hover:text-brand-700">{{ $product->name }}</a>
        </h3>

        @if ((float) $product->rating_count > 0)
            <div class="mt-1.5 flex items-center gap-1 text-xs text-slate-500" aria-label="Rated {{ number_format((float) $product->rating_avg, 1) }} out of 5 from {{ $product->rating_count }} reviews">
                <span class="font-semibold text-amber-600" aria-hidden="true">&#9733;</span>
                <span>{{ number_format((float) $product->rating_avg, 1) }} ({{ (int) $product->rating_count }})</span>
            </div>
        @endif

        <div class="mt-2.5 flex flex-wrap items-baseline gap-2">
            <span class="text-lg font-bold text-slate-900">{{ money($price, false) }}</span>
            @if ($compare && $compare > $price)
                <span class="text-xs text-slate-400 line-through">{{ money((int) $compare, false) }}</span>
            @endif
        </div>

        <div class="mt-1.5 text-xs">
            @if (! $inStock)
                <span class="font-medium text-rose-600">Out of stock</span>
            @elseif ($product->isLowStock())
                <span class="font-medium text-amber-700">Only {{ (int) $product->stock_quantity }} left</span>
            @else
                <span class="font-medium text-emerald-700">In stock</span>
            @endif
        </div>

        <div class="mt-auto pt-4">
            @if ($product->has_variants)
                <a href="{{ $productUrl }}" class="btn-outline btn-sm w-full">Choose Options</a>
            @elseif ($inStock && \Illuminate\Support\Facades\Route::has('cart.store'))
                <form method="POST" action="{{ route('cart.store') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn-primary btn-sm w-full">Add to Cart</button>
                </form>
            @else
                <a href="{{ $productUrl }}" class="btn-outline btn-sm w-full">View Details</a>
            @endif
        </div>
    </div>
</article>
