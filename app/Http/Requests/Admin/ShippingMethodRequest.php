<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class ShippingMethodRequest extends AdminRequest
{
    protected array $moneyFields = ['base_rate'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $method = $this->route('shipping_method');

        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:40', 'alpha_dash:ascii', Rule::unique('shipping_methods')->ignore($method), Rule::unique('shipping_methods', 'slug')->ignore($method)],
            'description' => ['nullable', 'string', 'max:255'],
            'base_rate' => $this->moneyRules(true),
            'estimated_days_min' => ['required', 'integer', 'min:0', 'max:60'],
            'estimated_days_max' => ['required', 'integer', 'gte:estimated_days_min', 'max:90'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
