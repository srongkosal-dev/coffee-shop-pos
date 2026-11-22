<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'purchase_number' => $this->purchase_number,
            'supplier' => $this->whenLoaded('supplier', fn () => ['id' => $this->supplier->id, 'name' => $this->supplier->name]),
            'purchase_date' => $this->purchase_date?->toDateString(),
            'status' => $this->status,
            'total_amount' => (float) $this->total_amount,
            'notes' => $this->notes,
            'created_by' => $this->whenLoaded('user', fn () => $this->user->name),
            'received_by' => $this->whenLoaded('receivedBy', fn () => $this->receivedBy?->name),
            'received_at' => $this->received_at?->toIso8601String(),
            'items' => $this->whenLoaded('details', fn () => $this->details->map(fn ($d) => [
                'id' => $d->id,
                'ingredient_id' => $d->ingredient_id,
                'ingredient_name' => $d->ingredient?->name,
                'unit' => $d->ingredient?->unit,
                'quantity' => (float) $d->quantity,
                'unit_cost' => (float) $d->unit_cost,
                'line_total' => (float) $d->line_total,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
