<?php

namespace App\Http\Requests\Categories;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryTeamRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['role_id' => ['required', 'integer', 'exists:roles,id'], 'permission' => ['required', 'string', 'in:view,create,edit,delete,manage']]; }
}
