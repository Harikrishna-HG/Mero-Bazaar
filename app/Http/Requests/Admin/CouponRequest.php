<?php

namespace App\Http\Requests\Admin;

use App\Support\Money;
use Illuminate\Validation\Rule;

class CouponRequest extends AdminRequest
{
    protected array $moneyFields = ['min_order_amount', 'max_discount_amount'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isPercentage = $this->input('type') === 'percentage';

        return [
            'code' => ['required', 'string', 'max:40', 'alpha_dash:ascii', Rule::unique('coupons')->ignore($this->route('coupon'))],
            'name' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(['percentage', 'fixed'])],
            'value' => $isPercentage ? ['required', 'integer', 'between:1,100'] : [...$this->moneyRules(true), 'gt:0'],
            'min_order_amount' => $this->moneyRules(),
            'max_discount_amount' => [...$this->moneyRules(), 'gt:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $data = parent::payload();
        $data['min_order_amount'] ??= 0;
        $data['value'] = $data['type'] === 'percentage' ? (int) $data['value'] : Money::fromNumericString((string) $data['value']);

        return $data;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
    }
}
