<?php

namespace App\Http\Requests\Library;

use Illuminate\Foundation\Http\FormRequest;

class LibraryIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['sort' => ['nullable', 'string', 'in:newest,oldest,title_asc,title_desc,category'], 'search' => ['nullable', 'string', 'max:255'], 'category_id' => ['nullable', 'string', 'max:20'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:50']]; }
}
