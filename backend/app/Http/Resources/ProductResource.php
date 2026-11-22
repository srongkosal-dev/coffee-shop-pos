<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => (float) $this->price,
            'image_url' => $this->image_url,
            'is_available' => $this->is_available,
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn () => ['id' => $this->category->id, 'name' => $this->category->name]),
            'modifier_group_ids' => $this->whenLoaded('modifierGroups', fn () => $this->modifierGroups->pluck('id')->values()),
            'modifier_groups' => $this->whenLoaded('modifierGroups', fn () => $this->modifierGroups->map(fn ($g) => [
                'id' => $g->id,
                'name' => $g->name,
                'selection_type' => $g->selection_type,
                'is_required' => $g->is_required,
                'options' => $g->relationLoaded('options') ? $g->options->map(fn ($o) => [
                    'id' => $o->id,
                    'name' => $o->name,
                    'price_adjustment' => (float) $o->price_adjustment,
                    'is_default' => $o->is_default,
                ])->values() : [],
            ])->values()),
            'recipe' => $this->whenLoaded('ingredients', fn () => $this->ingredients->map(fn ($i) => [
                'ingredient_id' => $i->id,
                'name' => $i->name,
                'unit' => $i->unit,
                'quantity' => (float) $i->pivot->quantity,
            ])),
        ];
    }
}
