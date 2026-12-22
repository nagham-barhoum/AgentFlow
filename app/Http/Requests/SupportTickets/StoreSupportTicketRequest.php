<?php

namespace App\Http\Requests\SupportTickets;

use App\Enums\SupportTicketPriority;
use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupportTicketRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists(Customer::class, 'id')],
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:16000'],
            'priority' => ['sometimes', 'required', 'string', Rule::enum(SupportTicketPriority::class)],
        ];
    }
}
