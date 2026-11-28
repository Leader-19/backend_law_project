<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class StoreFrontendUserCategoriesRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['assignments' => ['required', 'array', 'min:1', 'max:100'], 'assignments.*.category_id' => ['required', 'integer', 'distinct', 'exists:categories,id'], 'assignments.*.permissions' => ['required', 'array', 'min:1'], 'assignments.*.permissions.*' => ['required', 'string', 'distinct', 'in:view,create,edit,delete,manage']];
    }
}
