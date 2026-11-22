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
            'recipe' => $this->whenLoaded('ingredients', fn () => $this->ingredients->map(fn ($i) => [
                'ingredient_id' => $i->id,
                'name' => $i->name,
                'unit' => $i->unit,
                'quantity' => (float) $i->pivot->quantity,
            ])),
        ];
    }
}
