<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiningTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'table_number' => ['required', 'string', 'max:20', Rule::unique('dining_tables')->ignore($this->route('diningTable')?->id)],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'status' => ['sometimes', Rule::in(['available', 'occupied'])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
