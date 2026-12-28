<?php

namespace App\Http\Requests\Admin;

use App\Models\Address;
use Illuminate\Validation\Rule;

class ShippingZoneRequest extends AdminRequest
{
    protected array $moneyFields = ['rate', 'free_shipping_threshold'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'shipping_method_id' => ['required', 'integer', 'exists:shipping_methods,id'],
            'name' => ['required', 'string', 'max:120'],
            'province' => ['nullable', 'required_with:district', Rule::in(Address::PROVINCES)],
            'district' => ['nullable', 'string', 'max:80'],
            'rate' => $this->moneyRules(true),
            'free_shipping_threshold' => $this->moneyRules(),
            'estimated_days_min' => ['nullable', 'integer', 'min:0', 'max:60'],
            'estimated_days_max' => ['nullable', 'integer', 'gte:estimated_days_min', 'max:90'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
