<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ModifierGroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'selection_type' => $this->selection_type,
            'is_required' => $this->is_required,
            'scale_ingredient_id' => $this->scale_ingredient_id,
            'scale_ingredient' => $this->whenLoaded('scaleIngredient', fn () => $this->scaleIngredient?->name),
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'product_ids' => $this->whenLoaded('products', fn () => $this->products->pluck('id')->values()),
            'options' => $this->whenLoaded('options', fn () => $this->options->map(fn ($o) => [
                'id' => $o->id,
                'name' => $o->name,
                'price_adjustment' => (float) $o->price_adjustment,
                'ingredient_multiplier' => $o->ingredient_multiplier !== null ? (float) $o->ingredient_multiplier : null,
                'recipe_multiplier' => $o->recipe_multiplier !== null ? (float) $o->recipe_multiplier : null,
                'extra_ingredient_id' => $o->extra_ingredient_id,
                'extra_quantity' => $o->extra_quantity !== null ? (float) $o->extra_quantity : null,
                'is_default' => $o->is_default,
                'is_active' => $o->is_active,
            ])->values()),
        ];
    }
}
