<?php

namespace App\Http\Requests\Admin;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Shared behaviour for admin forms: authorization, automatic slugs and rupee to paisa conversion.
 */
abstract class AdminRequest extends FormRequest
{
    /** Rupee inputs that payload() converts to integer paisa. @var list<string> */
    protected array $moneyFields = [];

    /** Uploaded files are stored by the controller, so payload() leaves them out. @var list<string> */
    protected array $fileFields = [];

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $data = collect($this->validated())->except($this->fileFields)->all();

        foreach ($this->moneyFields as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = blank($data[$field]) ? null : Money::fromNumericString((string) $data[$field]);
            }
        }

        return $data;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('slug') && blank($this->input('slug'))) {
            $this->merge(['slug' => Str::slug((string) ($this->input('name') ?? $this->input('title')))]);
        }
    }

    /**
     * @return list<string>
     */
    protected function moneyRules(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'regex:/^\d{1,9}(\.\d{1,2})?$/', 'numeric'];
    }

    /**
     * @return list<string>
     */
    protected function imageRules(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=16,min_height=16,max_width=6000,max_height=6000'];
    }

    /**
     * @return list<string>
     */
    protected function linkRules(): array
    {
        return ['nullable', 'string', 'max:255', 'regex:~^(/(?!/)|https?://)~i'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            '*.regex' => 'The :attribute format is invalid.',
            'slug.required' => 'Enter a slug using English letters, numbers and hyphens.',
        ];
    }
}
