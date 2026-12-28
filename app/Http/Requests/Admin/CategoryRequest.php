<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CategoryRequest extends AdminRequest
{
    protected array $fileFields = ['image'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', 'alpha_dash:ascii', Rule::unique('categories')->ignore($this->route('category'))],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => $this->imageRules(),
            'is_active' => ['required', 'boolean'],
            'is_featured' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * A category cannot sit below itself or one of its own descendants.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $category = $this->route('category');
            $parentId = $this->integer('parent_id');
            for ($depth = 0; $category && $parentId && $depth < 20; $depth++) {
                if ($parentId === $category->id) {
                    $validator->errors()->add('parent_id', 'A category cannot be placed inside itself.');

                    return;
                }
                $parentId = (int) Category::whereKey($parentId)->value('parent_id');
            }
        }];
    }
}
