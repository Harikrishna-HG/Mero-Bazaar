<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class BrandRequest extends AdminRequest
{
    protected array $fileFields = ['logo'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', 'alpha_dash:ascii', Rule::unique('brands')->ignore($this->route('brand'))],
            'description' => ['nullable', 'string', 'max:2000'],
            'logo' => $this->imageRules(),
            'website' => ['nullable', 'url:http,https', 'max:190'],
            'is_active' => ['required', 'boolean'],
            'is_featured' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
