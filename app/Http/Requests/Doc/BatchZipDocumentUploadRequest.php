<?php

namespace App\Http\Requests\Doc;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class BatchZipDocumentUploadRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['zip_file' => ['required', 'file', 'mimetypes:application/zip,application/x-zip-compressed,application/x-zip,multipart/x-zip', 'max:524288'], 'category_id' => ['required', 'exists:categories,id'], 'description' => ['nullable', 'string', 'max:500']]; }

    public function importableFileCount(): int
    {
        $zip = new \ZipArchive;
        if ($zip->open($this->file('zip_file')->getRealPath()) !== true) {
            throw ValidationException::withMessages(['zip_file' => ['Unable to open the ZIP file.']]);
        }

        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
        $count = 0;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->statIndex($index);
            if ($entry && $entry['size'] > 0 && in_array(strtolower(pathinfo($entry['name'], PATHINFO_EXTENSION)), $allowed, true)) $count++;
        }
        $zip->close();

        if ($count === 0) throw ValidationException::withMessages(['zip_file' => ['The ZIP file contains no supported documents.']]);
        if ($count > 100) throw ValidationException::withMessages(['zip_file' => ['A ZIP import may contain at most 100 supported documents.']]);
        return $count;
    }
}
