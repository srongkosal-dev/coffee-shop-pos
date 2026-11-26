<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sale_id' => $this->sale_id,
            'invoice_number' => $this->whenLoaded('sale', fn () => $this->sale->invoice_number),
            'method' => $this->whenLoaded('paymentMethod', fn () => [
                'id' => $this->paymentMethod->id,
                'code' => $this->paymentMethod->code,
                'name' => $this->paymentMethod->name,
            ]),
            'amount' => (float) $this->amount,
            'amount_received' => $this->amount_received !== null ? (float) $this->amount_received : null,
            'change_amount' => (float) $this->change_amount,
            'currency' => $this->currency ?? 'USD',
            'exchange_rate' => $this->exchange_rate !== null ? (float) $this->exchange_rate : null,
            'amount_khr' => $this->amount_khr,
            'received_khr' => $this->received_khr,
            'change_khr' => $this->change_khr,
            'status' => $this->status,
            'reference' => $this->reference,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'cashier' => $this->whenLoaded('user', fn () => $this->user->name),
        ];
    }
}
