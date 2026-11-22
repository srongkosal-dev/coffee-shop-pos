<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Ingredient;
use App\Models\Sale;
use App\Models\SaleIngredientUsage;
use App\Models\StockMovement;
use Illuminate\Support\Collection;

/**
 * All stock changes go through this class, so every change is recorded in
 * stock_movements. Methods expect to be called INSIDE a DB::transaction.
 */
class InventoryService
{
    /**
     * Deduct the ingredients used by a sale (called when the sale is completed).
     *
     * 1. Read each product's recipe.
     * 2. Work out total consumption (recipe qty × quantity sold).
     * 3. Check there is enough stock — otherwise throw, and the whole
     *    transaction (including the status change) is rolled back.
     * 4. Deduct stock and write a "sale" stock movement.
     * 5. Save a usage snapshot with the cost per unit at this moment.
     *
     * Returns the total cost of goods sold for the sale.
     */
    public function consumeForSale(Sale $sale, ?int $userId = null): float
    {
        $sale->loadMissing('details.product.recipes.ingredient', 'details.modifiers');

        // What each line uses (recipe adjusted by its sugar / ice / size / add-ons),
        // and the total needed per ingredient across the whole sale.
        $perLine = [];
        $needed = [];
        foreach ($sale->details as $detail) {
            $perLine[$detail->id] = $this->lineConsumption($detail);
            foreach ($perLine[$detail->id] as $ingredientId => $qty) {
                $needed[$ingredientId] = ($needed[$ingredientId] ?? 0) + $qty;
            }
        }

        // Lock the ingredient rows so two tills cannot use the same stock at once.
        $ingredients = $this->lockIngredients(array_keys($needed));

        $shortages = [];
        foreach ($needed as $id => $qty) {
            $ingredient = $ingredients[$id];
            if ((float) $ingredient->current_stock + 0.0005 < $qty) {
                $shortages[] = sprintf('%s: need %s %s, only %s %s in stock',
                    $ingredient->name, $this->qty($qty), $ingredient->unit,
                    $this->qty($ingredient->current_stock), $ingredient->unit);
            }
        }
        if ($shortages) {
            throw new BusinessRuleException('Not enough stock to complete this sale.', ['stock' => $shortages]);
        }

        // Deduct stock once per ingredient.
        foreach ($needed as $id => $qty) {
            $ingredient = $ingredients[$id];
            $this->move($ingredient, -$qty, StockMovement::SALE, (float) $ingredient->average_cost,
                'sale', $sale->id, "Sale {$sale->invoice_number}", $userId);
        }

        // Record the usage and cost of every sale line.
        $totalCost = 0.0;
        foreach ($sale->details as $detail) {
            $lineCost = 0.0;
            foreach ($perLine[$detail->id] as $ingredientId => $lineQty) {
                $ingredient = $ingredients[$ingredientId];
                $qty = round($lineQty, 3);
                $unitCost = (float) $ingredient->average_cost;
                $cost = round($qty * $unitCost, 4);

                SaleIngredientUsage::create([
                    'sale_detail_id' => $detail->id,
                    'ingredient_id' => $ingredient->id,
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'total_cost' => $cost,
                ]);
                $lineCost += $cost;
            }

            $detail->update([
                'line_cost' => round($lineCost, 4),
                'unit_cost' => round($lineCost / $detail->quantity, 4),
            ]);
            $totalCost += $lineCost;
        }

        return round($totalCost, 4);
    }

    /**
     * Ingredients used by one sale line, for all its units.
     *   recipe qty × size multiplier × (sugar/ice level for that ingredient) × quantity
     *   + extra ingredients from add-ons (Extra shot = +18 g beans per cup)
     * Uses the option values COPIED onto the sale line at checkout.
     *
     * @return array<int, float> ingredient id => quantity
     */
    public function lineConsumption(\App\Models\SaleDetail $detail): array
    {
        $modifiers = $detail->modifiers;

        $recipeFactor = 1.0;
        $levelFactor = [];                       // ingredient id => multiplier
        foreach ($modifiers as $m) {
            if ($m->recipe_multiplier !== null) {
                $recipeFactor *= (float) $m->recipe_multiplier;
            }
            if ($m->scale_ingredient_id && $m->ingredient_multiplier !== null) {
                $levelFactor[$m->scale_ingredient_id] = ($levelFactor[$m->scale_ingredient_id] ?? 1.0) * (float) $m->ingredient_multiplier;
            }
        }

        $use = [];
        foreach ($detail->product->recipes as $line) {
            // Size scales what is measured (g, ml...), not what is counted:
            // a Large drink still uses ONE cup.
            $sizeFactor = $line->ingredient?->unit === 'pcs' ? 1.0 : $recipeFactor;
            $qty = (float) $line->quantity * $sizeFactor * ($levelFactor[$line->ingredient_id] ?? 1.0) * $detail->quantity;
            if ($qty > 0) {
                $use[$line->ingredient_id] = ($use[$line->ingredient_id] ?? 0) + $qty;
            }
        }
        foreach ($modifiers as $m) {
            if ($m->extra_ingredient_id && $m->extra_quantity) {
                $use[$m->extra_ingredient_id] = ($use[$m->extra_ingredient_id] ?? 0) + (float) $m->extra_quantity * $detail->quantity;
            }
        }

        return array_map(fn ($q) => round($q, 3), $use);
    }

    /**
     * Put back the stock of a completed sale that is being cancelled, at the
     * same cost that was recorded when it was used.
     */
    public function reverseSale(Sale $sale, ?int $userId = null): void
    {
        $usages = SaleIngredientUsage::whereIn('sale_detail_id', $sale->details()->pluck('id'))->get();
        $ingredients = $this->lockIngredients($usages->pluck('ingredient_id')->unique()->all());

        foreach ($usages->groupBy('ingredient_id') as $ingredientId => $rows) {
            $qty = (float) $rows->sum('quantity');
            $cost = $qty > 0 ? (float) $rows->sum('total_cost') / $qty : 0;
            $this->receive($ingredients[$ingredientId], $qty, $cost, StockMovement::SALE_REVERSAL,
                'sale', $sale->id, "Cancelled sale {$sale->invoice_number}", $userId);
        }
    }

    /**
     * Stock coming IN at a given cost (purchase received, sale reversal).
     * Updates the weighted average cost:
     *   new average = (old stock × old average + qty × cost) / (old stock + qty)
     */
    public function receive(Ingredient $ingredient, float $qty, float $unitCost, string $type,
        ?string $refType = null, ?int $refId = null, ?string $note = null, ?int $userId = null): StockMovement
    {
        $oldStock = max(0, (float) $ingredient->current_stock);
        $newStock = $oldStock + $qty;
        if ($newStock > 0) {
            $ingredient->average_cost = round(($oldStock * (float) $ingredient->average_cost + $qty * $unitCost) / $newStock, 4);
        }

        return $this->move($ingredient, $qty, $type, $unitCost, $refType, $refId, $note, $userId);
    }

    /**
     * Manual stock adjustment (count correction, spoilage, opening stock...).
     * Positive = add, negative = remove. Adding at a given cost updates the average.
     */
    public function adjust(Ingredient $ingredient, float $qty, ?float $unitCost, string $note, ?int $userId): StockMovement
    {
        $ingredient = $this->lockIngredients([$ingredient->id])[$ingredient->id];

        if ($qty < 0 && (float) $ingredient->current_stock + $qty < -0.0005) {
            throw new BusinessRuleException("Cannot remove more {$ingredient->name} than is in stock.");
        }

        if ($qty > 0 && $unitCost !== null) {
            return $this->receive($ingredient, $qty, $unitCost, StockMovement::ADJUSTMENT, null, null, $note, $userId);
        }

        return $this->move($ingredient, $qty, StockMovement::ADJUSTMENT, (float) $ingredient->average_cost, null, null, $note, $userId);
    }

    /** Change the stock figure and write the movement row. */
    private function move(Ingredient $ingredient, float $qty, string $type, float $unitCost,
        ?string $refType, ?int $refId, ?string $note, ?int $userId): StockMovement
    {
        $ingredient->current_stock = max(0, round((float) $ingredient->current_stock + $qty, 3));
        $ingredient->save();

        return StockMovement::create([
            'ingredient_id' => $ingredient->id,
            'type' => $type,
            'quantity' => round($qty, 3),
            'unit_cost' => round($unitCost, 4),
            'balance_after' => $ingredient->current_stock,
            'reference_type' => $refType,
            'reference_id' => $refId,
            'note' => $note,
            'user_id' => $userId,
        ]);
    }

    /** @return Collection<int, Ingredient> keyed by id */
    private function lockIngredients(array $ids): Collection
    {
        if (! $ids) {
            return collect();
        }

        return Ingredient::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
    }

    private function qty(float|string $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
    }
}
