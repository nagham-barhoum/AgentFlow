<?php

namespace App\Http\Requests\Documents;

use App\Enums\DocumentCategory;
use App\Models\Document;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends DocumentUploadRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Document::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category' => ['sometimes', Rule::enum(DocumentCategory::class)],
            'file' => self::PDF_RULES,
        ];
    }
}
