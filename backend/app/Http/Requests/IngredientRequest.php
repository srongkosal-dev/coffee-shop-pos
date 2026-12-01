<?php

namespace App\Http\Requests;

use App\Models\Ingredient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->route('ingredient') === null;

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('ingredients')->ignore($this->route('ingredient')?->id)],
            'unit' => ['required', Rule::in(Ingredient::UNITS)],
            'minimum_stock' => ['required', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],   // 2 MB
            'remove_image' => ['sometimes', 'boolean'],
            // Opening stock and cost can only be set when creating. Afterwards
            // stock changes only through purchases, sales and adjustments.
            'opening_stock' => [$creating ? 'nullable' : 'prohibited', 'numeric', 'min:0'],
            'opening_cost' => [$creating ? 'nullable' : 'prohibited', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'opening_stock.prohibited' => 'Use a stock adjustment to change stock.',
            'opening_cost.prohibited' => 'Cost is updated automatically by purchases.',
        ];
    }
}
