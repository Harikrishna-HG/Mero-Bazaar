<?php

namespace App\Http\Requests\Customer;

use App\Models\Address;
use App\Support\Nepal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        self::normalizePhone($this);
    }

    public static function normalizePhone(Request $request): void
    {
        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => preg_replace('/[\s-]/', '', $request->input('phone'))]);
        }
    }

    /** @return array<string, mixed> */
    public static function addressRules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:'.Nepal::mobilePhoneRegex()],
            'province' => ['required', Rule::in(Address::PROVINCES)],
            'district' => ['required', 'string', 'max:80'],
            'municipality' => ['required', 'string', 'max:120'],
            'ward_number' => ['required', 'integer', 'between:1,35'],
            'street' => ['required', 'string', 'max:190'],
            'landmark' => ['nullable', 'string', 'max:190'],
            'postal_code' => ['nullable', 'digits:5'],
        ];
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:40'],
            ...self::addressRules(),
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['phone.regex' => 'Please enter a valid Nepali mobile number (e.g. 9851012345).'];
    }
}
