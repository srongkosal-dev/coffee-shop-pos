<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates a POS checkout. Business rules are checked in SaleService. */
class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_type' => ['required', Rule::in(['dine_in', 'takeaway'])],
            // Required for dine-in, must be empty for takeaway.
            'dining_table_id' => ['nullable', 'integer', 'required_if:order_type,dine_in', 'prohibited_if:order_type,takeaway', 'exists:dining_tables,id'],
            'items' => ['required', 'array', 'min:1'],
            // The same product may appear on several lines with different options.
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.option_ids' => ['nullable', 'array', 'max:20'],
            'items.*.option_ids.*' => ['integer', 'distinct', 'exists:modifier_options,id'],
            'discount_type' => ['nullable', Rule::in(['amount', 'percent'])],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payments' => ['nullable', 'array'],
            'payments.*.payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'payments.*.currency' => ['nullable', Rule::in(['USD', 'KHR'])],
            'payments.*.amount' => ['required', 'numeric', 'gt:0'],
            'payments.*.amount_received' => ['nullable', 'numeric', 'gt:0'],
            'payments.*.reference' => ['nullable', 'string', 'max:100'],
            'complete' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'dining_table_id.required_if' => 'A dining table is required for dine-in orders.',
            'dining_table_id.prohibited_if' => 'Takeaway orders cannot have a dining table.',
            'items.required' => 'The cart is empty.',
        ];
    }
}
