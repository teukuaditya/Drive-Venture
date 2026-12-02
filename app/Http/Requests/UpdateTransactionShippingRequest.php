<?php

namespace App\Http\Requests;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransactionShippingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'shipping_status' => ['required', Rule::in(array_keys(Transaction::SHIPPING_STATUSES))],
            'shipping_resi' => ['nullable', 'string', 'max:100'],
        ];
    }
}
