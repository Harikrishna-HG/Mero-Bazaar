<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class ProductRequest extends AdminRequest
{
    protected array $moneyFields = ['base_price', 'compare_price'];

    protected array $fileFields = ['images', 'opening_stock'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'string', 'max:200', 'alpha_dash:ascii', Rule::unique('products')->ignore($product)],
            'sku' => ['required', 'string', 'max:60', 'alpha_dash:ascii', Rule::unique('products')->ignore($product), Rule::unique('product_variants')],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'base_price' => [...$this->moneyRules(true), 'gt:0'],
            'compare_price' => [...$this->moneyRules(), 'gt:base_price'],
            'opening_stock' => [Rule::excludeIf($product !== null), 'required', 'integer', 'min:0', 'max:100000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:10000'],
            'weight_grams' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'specifications' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'is_active' => ['required', 'boolean'],
            'is_featured' => ['required', 'boolean'],
            'is_new' => ['required', 'boolean'],
            'is_best_seller' => ['required', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => array_slice($this->imageRules(), 1),
        ];
    }

    /**
     * Specifications are typed one per line as "Name: value".
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $data = parent::payload();
        $data['specifications'] = self::parseLines((string) ($data['specifications'] ?? ''));

        return $data;
    }

    /**
     * @return array<string, string>
     */
    public static function parseLines(string $text): array
    {
        $pairs = [];
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            [$key, $value] = array_pad(array_map('trim', explode(':', $line, 2)), 2, '');
            if ($key !== '' && $value !== '') {
                $pairs[$key] = $value;
            }
        }

        return $pairs;
    }
}
