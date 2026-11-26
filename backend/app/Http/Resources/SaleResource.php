<?php

namespace App\Http\Resources;

use App\Models\Payment;
use App\Services\CurrencyService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $paid = $this->relationLoaded('payments')
            ? round((float) $this->payments->where('status', Payment::SUCCESS)->sum('amount'), 2)
            : null;
        $canSeeCost = $request->user()?->hasRole('admin', 'manager');

        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'order_type' => $this->order_type,
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'dining_table' => $this->whenLoaded('diningTable', fn () => $this->diningTable ? [
                'id' => $this->diningTable->id,
                'table_number' => $this->diningTable->table_number,
            ] : null),
            'cashier' => $this->whenLoaded('user', fn () => ['id' => $this->user->id, 'name' => $this->user->name]),
            'subtotal' => (float) $this->subtotal,
            'discount_amount' => (float) $this->discount_amount,
            'total_amount' => (float) $this->total_amount,
            'exchange_rate' => $rate = (float) ($this->exchange_rate ?: app(CurrencyService::class)->rate()),
            'total_khr' => app(CurrencyService::class)->toKhr((float) $this->total_amount, $rate),
            'paid_amount' => $paid,
            'balance_due' => $paid === null ? null : round((float) $this->total_amount - $paid, 2),
            'balance_due_khr' => $paid === null ? null : app(CurrencyService::class)->toKhr(max(0, (float) $this->total_amount - $paid), $rate),
            'change_amount' => $this->whenLoaded('payments', fn () => round((float) $this->payments->where('status', Payment::SUCCESS)->sum('change_amount'), 2)),
            // Cost and profit are only shown to managers and admins.
            'total_cost' => $this->when($canSeeCost, fn () => round((float) $this->total_cost, 2)),
            'notes' => $this->notes,
            'items' => $this->whenLoaded('details', fn () => $this->details->map(fn ($d) => [
                'id' => $d->id,
                'product_id' => $d->product_id,
                'product_name' => $d->product_name,
                'quantity' => $d->quantity,
                'base_price' => (float) $d->base_price,
                'unit_price' => (float) $d->unit_price,
                'options_summary' => $d->options_summary,
                'options' => $d->relationLoaded('modifiers') ? $d->modifiers->map(fn ($m) => [
                    'group' => $m->group_name,
                    'option' => $m->option_name,
                    'price_adjustment' => (float) $m->price_adjustment,
                ])->values() : [],
                'line_total' => (float) $d->line_total,
            ])),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'cancel_reason' => $this->cancel_reason,
            'cancelled_by' => $this->whenLoaded('cancelledBy', fn () => $this->cancelledBy?->name),
            'created_at' => $this->created_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
        ];
    }
}
