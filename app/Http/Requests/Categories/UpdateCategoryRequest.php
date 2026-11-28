<?php

namespace App\Http\Requests\Categories;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $routeCategory = $this->route('category');
        $id = (int) (is_object($routeCategory) ? $routeCategory->getKey() : $routeCategory);
        $excluded = [$id];
        $pending = [$id];
        while ($pending !== []) {
            $children = Category::whereIn('parent_id', $pending)->pluck('id')->all();
            $pending = array_values(array_diff($children, $excluded));
            $excluded = array_values(array_unique(array_merge($excluded, $children)));
        }

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id'), Rule::notIn($excluded)],
            'access_type' => ['required', Rule::in(['public', 'plan'])],
        ];
    }
}
