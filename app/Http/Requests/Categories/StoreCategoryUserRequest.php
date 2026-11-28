<?php

namespace App\Http\Requests\Categories;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryUserRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        if ($this->has('assignments')) {
            return ['assignments' => ['required', 'array'], 'assignments.*.user_id' => ['required', 'integer', 'exists:users,id'], 'assignments.*.permissions' => ['required', 'array'], 'assignments.*.permissions.*' => ['required', 'string', 'in:view,create,edit,delete,manage']];
        }
        return ['user_id' => ['required', 'integer', 'exists:users,id'], 'permission' => ['required', 'string', 'in:view,create,edit,delete,manage']];
    }
}
