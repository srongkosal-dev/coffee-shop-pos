<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => $this->whenLoaded('category', fn () => ['id' => $this->category->id, 'name' => $this->category->name]),
            'expense_category_id' => $this->expense_category_id,
            'amount' => (float) $this->amount,
            'expense_date' => $this->expense_date?->toDateString(),
            'description' => $this->description,
            'reference' => $this->reference,
            'recorded_by' => $this->whenLoaded('user', fn () => $this->user->name),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
