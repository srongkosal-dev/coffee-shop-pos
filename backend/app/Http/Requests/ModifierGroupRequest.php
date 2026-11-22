<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** A modifier group with its options, sent together from the admin page. */
class ModifierGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('modifier_groups')->ignore($this->route('modifierGroup')?->id)],
            'selection_type' => ['required', Rule::in(['single', 'multiple'])],
            'is_required' => ['sometimes', 'boolean'],
            'scale_ingredient_id' => ['nullable', 'integer', 'exists:ingredients,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
            'options' => ['required', 'array', 'min:1', 'max:30'],
            'options.*.id' => ['nullable', 'integer'],
            'options.*.name' => ['required', 'string', 'max:100', 'distinct'],
            'options.*.price_adjustment' => ['nullable', 'numeric', 'min:-1000', 'max:1000'],
            'options.*.ingredient_multiplier' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'options.*.recipe_multiplier' => ['nullable', 'numeric', 'gt:0', 'max:10'],
            'options.*.extra_ingredient_id' => ['nullable', 'integer', 'exists:ingredients,id'],
            'options.*.extra_quantity' => ['nullable', 'numeric', 'gt:0', 'required_with:options.*.extra_ingredient_id'],
            'options.*.is_default' => ['sometimes', 'boolean'],
            'options.*.is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $defaults = collect($this->input('options', []))->filter(fn ($o) => ! empty($o['is_default']))->count();
            if ($this->input('selection_type') === 'single' && $defaults > 1) {
                $validator->errors()->add('options', 'A single-choice group can have only one default option.');
            }
        }];
    }
}
