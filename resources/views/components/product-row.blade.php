@props(['id', 'title', 'products', 'url' => null])

@if ($products->isNotEmpty())
    <section class="container-page mt-12" aria-labelledby="{{ $id }}-heading">
        <x-section-heading :id="$id.'-heading'" :title="$title" :url="$url" />
        <div class="mt-5 grid grid-cols-2 gap-3 sm:gap-5 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($products as $product)<x-product-card :product="$product" />@endforeach
        </div>
    </section>
@endif
