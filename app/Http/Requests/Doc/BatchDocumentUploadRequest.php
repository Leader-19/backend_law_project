<?php

namespace App\Http\Requests\Doc;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class BatchDocumentUploadRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['doc_upload' => ['required', 'array', 'min:1', 'max:50'], 'doc_upload.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx', 'max:2097152'], 'category_id' => ['required', 'exists:categories,id'], 'description' => ['nullable', 'string', 'max:500']]; }

    public function assertAllFilesUploaded(): void
    {
        foreach ($this->file('doc_upload', []) as $file) {
            if ($file->getError() !== UPLOAD_ERR_OK) {
                throw ValidationException::withMessages(['doc_upload' => ['One or more files failed to upload. Please try again.']]);
            }
        }
    }
}
