<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Ingredient;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Purchases from suppliers. Stock and average cost change ONLY when a
 * purchase is received.
 */
class PurchaseService
{
    public function __construct(private InventoryService $inventory)
    {
    }

    /** $data: supplier_id, purchase_date, notes, items[{ingredient_id, quantity, unit_cost}] */
    public function create(array $data, User $user): Purchase
    {
        return DB::transaction(function () use ($data, $user) {
            $purchase = Purchase::create([
                'purchase_number' => 'TMP-'.uniqid(),
                'supplier_id' => $data['supplier_id'],
                'user_id' => $user->id,
                'purchase_date' => $data['purchase_date'],
                'status' => Purchase::ORDERED,
                'notes' => $data['notes'] ?? null,
            ]);
            $purchase->update(['purchase_number' => 'PO-'.now()->format('Ymd').'-'.str_pad($purchase->id, 5, '0', STR_PAD_LEFT)]);
            $this->saveLines($purchase, $data['items']);
            AuditLogger::log('created', $purchase, null, ['total_amount' => $purchase->total_amount]);

            return $this->load($purchase);
        });
    }

    /** Only purchases that are still "ordered" can be edited. */
    public function update(Purchase $purchase, array $data): Purchase
    {
        $this->assertOrdered($purchase, 'edited');

        return DB::transaction(function () use ($purchase, $data) {
            $purchase->update([
                'supplier_id' => $data['supplier_id'],
                'purchase_date' => $data['purchase_date'],
                'notes' => $data['notes'] ?? null,
            ]);
            $purchase->details()->delete();
            $this->saveLines($purchase, $data['items']);
            AuditLogger::log('updated', $purchase, null, ['total_amount' => $purchase->total_amount]);

            return $this->load($purchase);
        });
    }

    /**
     * Mark the purchase received: add each line to stock at its unit cost and
     * recalculate the weighted average cost of each ingredient.
     */
    public function receive(Purchase $purchase, User $user): Purchase
    {
        return DB::transaction(function () use ($purchase, $user) {
            $purchase = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            $this->assertOrdered($purchase, 'received');

            foreach ($purchase->details as $line) {
                $ingredient = Ingredient::whereKey($line->ingredient_id)->lockForUpdate()->firstOrFail();
                $this->inventory->receive($ingredient, (float) $line->quantity, (float) $line->unit_cost,
                    StockMovement::PURCHASE, 'purchase', $purchase->id, "Purchase {$purchase->purchase_number}", $user->id);
            }

            $purchase->update(['status' => Purchase::RECEIVED, 'received_at' => now(), 'received_by' => $user->id]);
            AuditLogger::log('received', $purchase, ['status' => Purchase::ORDERED], ['status' => Purchase::RECEIVED]);

            return $this->load($purchase);
        });
    }

    public function cancel(Purchase $purchase): Purchase
    {
        $this->assertOrdered($purchase, 'cancelled');
        $purchase->update(['status' => Purchase::CANCELLED]);
        AuditLogger::log('cancelled', $purchase);

        return $this->load($purchase);
    }

    public function load(Purchase $purchase): Purchase
    {
        return $purchase->fresh(['supplier', 'user', 'receivedBy', 'details.ingredient']);
    }

    private function saveLines(Purchase $purchase, array $items): void
    {
        $total = 0.0;
        foreach ($items as $item) {
            $lineTotal = round((float) $item['quantity'] * (float) $item['unit_cost'], 2);
            $purchase->details()->create([
                'ingredient_id' => $item['ingredient_id'],
                'quantity' => $item['quantity'],
                'unit_cost' => $item['unit_cost'],
                'line_total' => $lineTotal,
            ]);
            $total += $lineTotal;
        }
        $purchase->update(['total_amount' => round($total, 2)]);
    }

    private function assertOrdered(Purchase $purchase, string $action): void
    {
        if ($purchase->status !== Purchase::ORDERED) {
            throw new BusinessRuleException("This purchase is {$purchase->status} and cannot be {$action}.");
        }
    }
}
