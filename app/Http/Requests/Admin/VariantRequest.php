<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class VariantRequest extends AdminRequest
{
    protected array $moneyFields = ['price', 'compare_price'];

    protected array $fileFields = ['image', 'opening_stock'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $variant = $this->route('variant');

        return [
            'name' => ['required', 'string', 'max:120'],
            'sku' => ['required', 'string', 'max:60', 'alpha_dash:ascii', Rule::unique('product_variants')->ignore($variant), Rule::unique('products')],
            'price' => [...$this->moneyRules(true), 'gt:0'],
            'compare_price' => [...$this->moneyRules(), 'gt:price'],
            'opening_stock' => [Rule::excludeIf($variant !== null), 'required', 'integer', 'min:0', 'max:100000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:10000'],
            'weight_grams' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'options' => ['nullable', 'string', 'max:1000'],
            'image' => $this->imageRules(),
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $data = parent::payload();
        $data['attributes'] = ProductRequest::parseLines((string) ($data['options'] ?? ''));
        unset($data['options']);

        return $data;
    }
}
