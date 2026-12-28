<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class BlogPostRequest extends AdminRequest
{
    protected array $fileFields = ['featured_image'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'blog_category_id' => ['nullable', 'integer', 'exists:blog_categories,id'],
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'string', 'max:200', 'alpha_dash:ascii', Rule::unique('blog_posts')->ignore($this->route('blog_post'))],
            'excerpt' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:100000'],
            'featured_image' => $this->imageRules(),
            'tags' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['required', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $data = parent::payload();
        $data['tags'] = array_values(array_filter(array_map('trim', explode(',', (string) ($data['tags'] ?? '')))));
        if ($data['status'] === 'published') {
            $data['published_at'] ??= now();
        }

        return $data;
    }
}
