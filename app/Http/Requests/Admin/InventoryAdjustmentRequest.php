<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class InventoryAdjustmentRequest extends AdminRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_variant_id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')->where('product_id', $this->route('product')->id)],
            'type' => ['required', Rule::in(['restock', 'adjustment', 'correction'])],
            'quantity' => ['required', 'integer', 'not_in:0', 'between:-100000,100000'],
            'reason' => ['required', 'string', 'max:190'],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
