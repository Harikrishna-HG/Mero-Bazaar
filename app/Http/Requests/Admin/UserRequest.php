<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Support\Nepal;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Used for customers by every administrator, and for administrators by Super Admins only.
 */
class UserRequest extends AdminRequest
{
    public function authorize(): bool
    {
        return $this->routeIs('admin.administrators.*')
            ? (bool) $this->user()?->isSuperAdmin()
            : parent::authorize();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $account */
        $account = $this->route('administrator') ?? $this->route('customer');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:190', Rule::unique('users')->ignore($account)],
            'phone' => ['nullable', 'string', 'regex:'.Nepal::mobilePhoneRegex()],
            'password' => [$account ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'role' => [Rule::excludeIf(! $this->routeIs('admin.administrators.*')), 'required', Rule::in(['admin', 'super_admin'])],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
