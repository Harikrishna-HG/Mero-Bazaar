<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class BannerRequest extends AdminRequest
{
    protected array $fileFields = ['image', 'mobile_image'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:500'],
            'badge_text' => ['nullable', 'string', 'max:40'],
            'image' => $this->imageRules($this->route('banner') === null),
            'mobile_image' => $this->imageRules(),
            'cta_text' => ['nullable', 'string', 'max:40', 'required_with:cta_url'],
            'cta_url' => $this->linkRules(),
            'secondary_cta_text' => ['nullable', 'string', 'max:40', 'required_with:secondary_cta_url'],
            'secondary_cta_url' => $this->linkRules(),
            'placement' => ['required', Rule::in(['hero', 'promo'])],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
