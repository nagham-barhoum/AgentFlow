<?php

namespace App\Http\Requests\Documents;

class StoreDocumentVersionRequest extends DocumentUploadRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('uploadVersion', $this->route('document'));
    }

    public function rules(): array
    {
        return [
            'file' => self::PDF_RULES,
            'change_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
