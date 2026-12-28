<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\Admin\PageController;
use Illuminate\Validation\Rule;

class PageRequest extends AdminRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $page = $this->route('page');
        $isSystemPage = $page && in_array($page->slug, PageController::SYSTEM_SLUGS, true);

        return [
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'string', 'max:190', 'alpha_dash:ascii', Rule::unique('pages')->ignore($page), ...($isSystemPage ? [Rule::in([$page->slug])] : [])],
            'excerpt' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:50000'],
            'is_published' => ['required', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...parent::messages(), 'slug.in' => 'The address of a built-in page cannot be changed.'];
    }
}
