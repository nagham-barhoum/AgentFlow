<?php

namespace App\Http\Requests\SupportTickets;

use App\Enums\SupportTicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSupportTicketStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'resolution' => ['exclude_unless:status,resolved', 'required', 'string', 'max:5000'],
            'status' => ['required', 'string', Rule::enum(SupportTicketStatus::class)],
        ];
    }
}
