<?php

namespace App\Http\Requests\Documents;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListDocumentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Document::class);
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', Rule::enum(DocumentCategory::class)],
            'status' => ['nullable', 'string', Rule::enum(DocumentStatus::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
