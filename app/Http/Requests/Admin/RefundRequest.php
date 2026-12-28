<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class RefundRequest extends AdminRequest
{
    protected array $moneyFields = ['amount'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'request_token' => ['required', 'uuid'],
            'payment_transaction_id' => ['nullable', 'integer', Rule::exists('payment_transactions', 'id')->where('order_id', $this->route('order')->id)],
            'amount' => [...$this->moneyRules(true), 'gt:0'],
            'reason' => ['required', 'string', 'max:500'],
            'method' => ['required', Rule::in(['gateway', 'manual', 'cash'])],
            'gateway_reference' => ['nullable', 'required_unless:method,gateway', 'string', 'max:120'],
            'mobile' => ['nullable', 'regex:/^9\d{9}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...parent::messages(), 'gateway_reference.required_unless' => 'Enter the merchant portal reference or cash receipt number.'];
    }
}
