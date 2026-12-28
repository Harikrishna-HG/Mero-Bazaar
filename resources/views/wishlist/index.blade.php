<x-account-layout title="My wishlist">
    <h1 class="text-xl font-extrabold">My wishlist</h1>
    @if ($products->isEmpty())
        <x-empty-state class="mt-5" title="Your wishlist is empty" description="Save products you like and find them here later." :action-url="route('shop.index')" action-text="Browse products" />
    @else
        <div class="mt-5 grid grid-cols-2 gap-4 md:grid-cols-3">
            @foreach ($products as $product)
                <div class="flex flex-col gap-2">
                    <x-product-card :product="$product" class="flex-1" />
                    <div class="flex gap-2">
                        @if ($product->isInStock())<form method="POST" action="{{ route('wishlist.move-to-cart', $product) }}" class="flex-1">@csrf<button class="btn-outline btn-sm w-full">Move to cart</button></form>@endif
                        <form method="POST" action="{{ route('wishlist.destroy', $product) }}">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-rose-700">Remove<span class="sr-only"> {{ $product->name }}</span></button></form>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $products->links() }}</div>
    @endif
</x-account-layout>
