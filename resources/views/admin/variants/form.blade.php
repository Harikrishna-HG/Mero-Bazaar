<x-admin-layout :title="($variant->exists ? 'Edit' : 'Add').' variant: '.$product->name">
    <x-admin.form :action="$variant->exists ? route('admin.variants.update', $variant) : route('admin.variants.store', $product)" :method="$variant->exists ? 'PUT' : 'POST'" :cancel="route('admin.products.show', $product)">
        <x-admin.panel columns>
            <x-form.input name="name" label="Name" :value="$variant->name" required maxlength="120" help="For example 128GB / Navy" />
            <x-form.input name="sku" label="SKU" :value="$variant->sku" required maxlength="60" />
            <x-form.input name="price" label="Price (Rs.)" inputmode="decimal" :value="$variant->price ? money_input($variant->price) : null" required />
            <x-form.input name="compare_price" label="Price before discount (Rs.)" inputmode="decimal" :value="$variant->compare_price ? money_input($variant->compare_price) : null" />
            @unless ($variant->exists)<x-form.input name="opening_stock" label="Opening stock" type="number" min="0" value="0" required />@endunless
            <x-form.input name="low_stock_threshold" label="Low-stock alert at" type="number" min="0" :value="$variant->low_stock_threshold" required />
            <x-form.input name="weight_grams" label="Weight (grams)" type="number" min="0" :value="$variant->weight_grams" />
            <x-form.textarea name="options" label="Options" rows="3" :value="collect($variant->getAttribute('attributes'))->map(fn ($v, $k) => $k.': '.$v)->implode(PHP_EOL)" help="One per line, for example Color: Navy" />
            <x-form.image name="image" label="Image" :current="$variant->image ? $variant->imageUrl() : null" />
            <x-form.checkbox name="is_active" label="Available for sale" :checked="$variant->is_active" />
        </x-admin.panel>
    </x-admin.form>
</x-admin-layout>
