<?php

namespace App\Http\Requests;

use App\Http\Requests\Customer\AddressRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        AddressRequest::normalizePhone($this);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $usesSavedAddress = $this->filled('address_id');

        return [
            'idempotency_key' => ['required', 'uuid'],
            'address_id' => ['nullable', 'integer', Rule::exists('addresses', 'id')->where('user_id', $this->user()->id)],
            ...($usesSavedAddress ? [] : AddressRequest::addressRules()),
            'save_address' => ['nullable', 'boolean'],
            'shipping_method_id' => ['required', 'integer'],
            'payment_method' => ['required', 'in:cod,esewa,khalti'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Please enter a valid Nepali mobile number (e.g. 9851012345).',
            'shipping_method_id.required' => 'Please choose a delivery method.',
            'payment_method.required' => 'Please choose a payment method.',
        ];
    }
}
