<?php

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListOrdersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'overdue' => ['nullable', 'string', Rule::in(['all', 'this_week'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
