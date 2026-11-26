<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            // USD or KHR. amount and amount_received are in this currency.
            'currency' => ['nullable', Rule::in(['USD', 'KHR'])],
            'amount' => ['required', 'numeric', 'gt:0'],
            'amount_received' => ['nullable', 'numeric', 'gt:0'],
            'reference' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['success', 'failed'])],
        ];
    }
}
