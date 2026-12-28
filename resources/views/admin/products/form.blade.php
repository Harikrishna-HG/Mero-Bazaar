<x-admin-layout :title="$product->exists ? 'Edit product' : 'Add product'">
    <x-admin.form :action="$product->exists ? route('admin.products.update', $product) : route('admin.products.store')" :method="$product->exists ? 'PUT' : 'POST'" :cancel="$product->exists ? route('admin.products.show', $product) : route('admin.products.index')">
        <x-admin.panel title="Details" columns>
            <x-form.input name="name" label="Name" :value="$product->name" required maxlength="190" />
            <x-form.input name="slug" label="Web address (slug)" :value="$product->slug" maxlength="200" help="Leave empty to create it from the name." />
            <x-form.input name="sku" label="SKU" :value="$product->sku" required maxlength="60" />
            <x-form.select name="category_id" label="Category" :options="$categories" :value="$product->category_id" placeholder="Choose a category" required />
            <x-form.select name="brand_id" label="Brand" :options="$brands" :value="$product->brand_id" placeholder="No brand" />
            <x-form.input name="weight_grams" label="Weight (grams)" type="number" min="0" :value="$product->weight_grams" />
            <div class="sm:col-span-2"><x-form.input name="short_description" label="Short description" :value="$product->short_description" maxlength="255" /></div>
            <div class="sm:col-span-2"><x-form.textarea name="description" label="Description" :value="$product->description" rows="7" help="Basic HTML (paragraphs, headings, lists, bold) is allowed. Scripts are removed." /></div>
            <div class="sm:col-span-2"><x-form.textarea name="specifications" label="Specifications" :value="collect($product->specifications)->map(fn ($v, $k) => $k.': '.$v)->implode(PHP_EOL)" rows="5" help="One per line, for example Battery: 5000 mAh" /></div>
        </x-admin.panel>
        <x-admin.panel title="Price and stock" columns>
            @if ($product->has_variants)<p class="text-sm text-slate-600 sm:col-span-2">This product has variants. Its price follows the cheapest active variant and its stock is the total of all active variants.</p>@endif
            <x-form.input name="base_price" label="Price (Rs.)" inputmode="decimal" :value="$product->base_price ? money_input($product->base_price) : null" required :readonly="$product->has_variants" />
            <x-form.input name="compare_price" label="Price before discount (Rs.)" inputmode="decimal" :value="$product->compare_price ? money_input($product->compare_price) : null" :readonly="$product->has_variants" />
            @unless ($product->exists)<x-form.input name="opening_stock" label="Opening stock" type="number" min="0" value="0" required />@endunless
            <x-form.input name="low_stock_threshold" label="Low-stock alert at" type="number" min="0" :value="$product->low_stock_threshold" required />
            @if ($product->exists)<p class="self-end text-sm text-slate-600">Stock: {{ $product->stock_quantity }}. <a href="{{ route('admin.inventory.show', $product) }}" class="font-semibold text-brand-700 hover:underline">Adjust stock</a></p>@endif
        </x-admin.panel>
        <x-admin.panel title="Images">
            <div><label for="images" class="label">Add images</label><input id="images" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="block w-full text-sm"><p class="mt-1 text-xs text-slate-500">Up to 8 at a time. JPG, PNG or WebP, 2 MB each.@if ($product->exists) Manage current images on the product page.@endif</p>@error('images')<p class="form-error">{{ $message }}</p>@enderror @error('images.*')<p class="form-error">{{ $message }}</p>@enderror</div>
        </x-admin.panel>
        <x-admin.panel title="Visibility" columns>
            <x-form.select name="status" label="Status" :options="['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']" :value="$product->status" required />
            <div class="space-y-3 sm:pt-7">
                <x-form.checkbox name="is_active" label="Visible in the store" :checked="$product->is_active" />
                <x-form.checkbox name="is_featured" label="Featured on the home page" :checked="$product->is_featured" />
                <x-form.checkbox name="is_new" label="New arrival" :checked="$product->is_new" />
                <x-form.checkbox name="is_best_seller" label="Best seller" :checked="$product->is_best_seller" />
            </div>
        </x-admin.panel>
        <x-admin.seo-fields :model="$product" />
    </x-admin.form>
</x-admin-layout>
