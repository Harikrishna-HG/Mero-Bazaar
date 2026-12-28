<x-store-layout :title="$heading" :meta-description="$category?->meta_description ?? $brand?->meta_description ?? $intro" :canonical="$products->currentPage() > 1 ? url()->current().'?page='.$products->currentPage() : url()->current()">
    <div class="container-page pt-6" x-data="{ filters: false }">
        <x-breadcrumbs :items="$category ? ['Categories' => route('categories.index'), $category->name => null] : ($brand ? ['Brands' => route('brands.index'), $brand->name => null] : [$heading => null])" />
        <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-2xl">
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $heading }}</h1>
                @if ($intro)<p class="mt-1.5 text-sm text-slate-600">{{ $intro }}</p>@endif
            </div>
            <p class="text-sm text-slate-600" role="status">{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</p>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[250px_minmax(0,1fr)]">
            <button type="button" class="btn-outline lg:hidden" @click="filters = ! filters" :aria-expanded="filters" aria-controls="filter-panel">Filter and sort</button>
            <form id="filter-panel" method="GET" action="{{ url()->current() }}" class="card h-fit space-y-5 p-5 lg:!block" :class="filters || 'hidden'" aria-label="Product filters">
                @if (request('offer'))<input type="hidden" name="offer" value="1">@endif
                <x-form.input id="filter-q" name="q" label="Keyword" type="search" :value="request('q')" maxlength="120" />
                <x-form.select id="filter-sort" name="sort" label="Sort by" :options="$sorts" :value="request('sort', 'newest')" />
                @unless ($category)<x-form.select id="filter-category" name="category" label="Category" :options="$categories->pluck('name', 'slug')" :value="request('category')" placeholder="All categories" />@endunless
                @unless ($brand)<x-form.select id="filter-brand" name="brand" label="Brand" :options="$brands->pluck('name', 'slug')" :value="request('brand')" placeholder="All brands" />@endunless
                <fieldset>
                    <legend class="label">Price (Rs.)</legend>
                    <div class="flex items-center gap-2">
                        <input type="number" name="min_price" min="0" value="{{ request('min_price') }}" placeholder="Min" aria-label="Minimum price in rupees">
                        <span aria-hidden="true">–</span>
                        <input type="number" name="max_price" min="0" value="{{ request('max_price') }}" placeholder="Max" aria-label="Maximum price in rupees">
                    </div>
                </fieldset>
                <x-form.select id="filter-rating" name="rating" label="Rating" :options="[4 => '4 stars and up', 3 => '3 stars and up', 2 => '2 stars and up']" :value="request('rating')" placeholder="Any rating" />
                <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="availability" value="in_stock" @checked(request('availability') === 'in_stock') class="rounded border-gray-300 text-brand-700 focus:ring-brand-600"> In stock only</label>
                <div class="flex gap-2"><button class="btn-primary flex-1">Apply</button><a href="{{ url()->current() }}" class="btn-outline">Reset</a></div>
            </form>

            <div>
                @if ($products->isEmpty())
                    <x-empty-state title="No products match" description="Try a different keyword, or remove some filters." :action-url="route('shop.index')" action-text="View all products" />
                @else
                    <div class="grid grid-cols-2 gap-3 sm:gap-5 md:grid-cols-3">
                        @foreach ($products as $product)<x-product-card :product="$product" />@endforeach
                    </div>
                    <div class="mt-8">{{ $products->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-store-layout>
