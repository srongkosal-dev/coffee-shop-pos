<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IngredientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'unit' => $this->unit,
            'image_url' => $this->image_url,
            'current_stock' => (float) $this->current_stock,
            'minimum_stock' => (float) $this->minimum_stock,
            'average_cost' => (float) $this->average_cost,
            'stock_value' => round((float) $this->current_stock * (float) $this->average_cost, 2),
            'is_low_stock' => $this->isLowStock(),
            'is_active' => $this->is_active,
            'used_in_products' => $this->whenCounted('products'),
        ];
    }
}
