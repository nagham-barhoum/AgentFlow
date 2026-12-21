<?php

namespace App\Http\Requests\Orders;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists(Customer::class, 'id')],
            'expected_delivery_at' => ['required', 'date_format:Y-m-d\TH:i'],
        ];
    }
}
