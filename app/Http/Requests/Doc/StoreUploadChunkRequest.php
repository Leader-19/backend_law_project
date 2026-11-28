<?php

namespace App\Http\Requests\Doc;

use Illuminate\Foundation\Http\FormRequest;

class StoreUploadChunkRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['chunk_index' => $this->input('chunk_index', $this->header('X-Chunk-Index'))]);
    }
    public function authorize(): bool { return true; }
    public function rules(): array { return ['chunk_index' => ['required', 'integer', 'min:0']]; }
}
