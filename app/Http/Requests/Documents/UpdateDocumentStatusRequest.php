<?php

namespace App\Http\Requests\Documents;

use App\Enums\DocumentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocumentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('document'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(DocumentStatus::class)],
        ];
    }
}
