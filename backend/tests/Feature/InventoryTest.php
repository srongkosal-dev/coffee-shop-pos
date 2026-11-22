<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Role;
use App\Models\Sale;
use App\Models\StockMovement;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use BuildsShop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildShop(beansStock: 1000, milkStock: 5000);
        $this->actingAsRole(Role::MANAGER);
    }

    private function sellCappuccinos(int $qty): array
    {
        return $this->postJson('/api/v1/sales', $this->cappuccinoOrder($qty, [
            'payments' => [$this->cash(round(2.75 * $qty, 2))], 'complete' => true,
        ]))->assertCreated()->json('data');
    }

    /** The example from the spec: two Cappuccinos use 36 g beans and 300 ml milk. */
    public function test_two_cappuccinos_deduct_36g_beans_and_300ml_milk(): void
    {
        $sale = $this->sellCappuccinos(2);

        $this->assertEquals(964, (float) $this->beans->fresh()->current_stock);   // 1000 - 36
        $this->assertEquals(4700, (float) $this->milk->fresh()->current_stock);   // 5000 - 300

        $this->assertDatabaseHas('stock_movements', ['ingredient_id' => $this->beans->id, 'type' => 'sale', 'quantity' => -36, 'balance_after' => 964]);
        $this->assertDatabaseHas('stock_movements', ['ingredient_id' => $this->milk->id, 'type' => 'sale', 'quantity' => -300, 'balance_after' => 4700]);

        // COGS: 36 × 0.02 + 300 × 0.0015 = 0.72 + 0.45 = 1.17
        $this->assertEquals(1.17, $sale['total_cost']);
        $this->assertDatabaseHas('sale_ingredient_usages', ['ingredient_id' => $this->beans->id, 'quantity' => 36, 'unit_cost' => 0.02, 'total_cost' => 0.72]);
    }

    public function test_stock_is_not_deducted_before_completion(): void
    {
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2))->assertCreated();

        $this->assertEquals(1000, (float) $this->beans->fresh()->current_stock);
    }

    public function test_failed_completion_rolls_back_everything(): void
    {
        $this->beans->update(['current_stock' => 20]);   // enough for 1 cup, not 2

        $id = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2, ['payments' => [$this->cash(5.50)]]))->json('data.id');

        $this->patchJson("/api/v1/sales/$id/status", ['status' => 'completed'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Not enough stock to complete this sale.');

        // Nothing changed: sale still open, milk untouched, no usage or movement rows.
        $this->assertSame(Sale::PENDING, Sale::find($id)->status);
        $this->assertEquals(20, (float) $this->beans->fresh()->current_stock);
        $this->assertEquals(5000, (float) $this->milk->fresh()->current_stock);
        $this->assertDatabaseMissing('stock_movements', ['type' => 'sale']);
        $this->assertDatabaseCount('sale_ingredient_usages', 0);
    }

    public function test_checkout_with_complete_flag_rolls_back_the_whole_sale_when_stock_is_short(): void
    {
        $this->milk->update(['current_stock' => 100]);

        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1, ['payments' => [$this->cash(2.75)], 'complete' => true]))
            ->assertStatus(422);

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_cancelled_completed_sale_returns_stock(): void
    {
        $sale = $this->sellCappuccinos(2);
        $this->assertEquals(964, (float) $this->beans->fresh()->current_stock);

        $this->postJson("/api/v1/sales/{$sale['id']}/cancel", ['reason' => 'Wrong order'])->assertOk();

        $this->assertEquals(1000, (float) $this->beans->fresh()->current_stock);
        $this->assertEquals(5000, (float) $this->milk->fresh()->current_stock);
        $this->assertDatabaseHas('stock_movements', ['ingredient_id' => $this->beans->id, 'type' => 'sale_reversal', 'quantity' => 36]);
        // Average cost is unchanged because stock came back at the same cost.
        $this->assertEquals(0.02, (float) $this->beans->fresh()->average_cost);
    }

    public function test_historical_cost_does_not_change_when_ingredient_cost_changes(): void
    {
        $sale = $this->sellCappuccinos(2);

        // Beans get more expensive later (e.g. a new purchase at a higher price).
        $this->beans->update(['average_cost' => 0.05]);

        $this->assertEquals(1.17, round((float) Sale::find($sale['id'])->total_cost, 2));
        $this->assertEquals(0.02, (float) Sale::find($sale['id'])->ingredientUsages()->where('sale_ingredient_usages.ingredient_id', $this->beans->id)->value('sale_ingredient_usages.unit_cost'));

        // A new sale uses the new cost: 36 × 0.05 + 0.45 = 2.25
        $second = $this->sellCappuccinos(2);
        $this->assertEquals(2.25, $second['total_cost']);
    }

    public function test_product_without_recipe_has_zero_cost(): void
    {
        $sale = $this->postJson('/api/v1/sales', [
            'order_type' => 'takeaway', 'items' => [['product_id' => $this->cake->id, 'quantity' => 1]],
            'payments' => [$this->cash(2.5)], 'complete' => true,
        ])->assertCreated()->json('data');

        $this->assertEquals(0, $sale['total_cost']);
    }

    public function test_recipe_can_be_viewed_and_replaced(): void
    {
        $this->getJson("/api/v1/products/{$this->cappuccino->id}/recipe")->assertOk()->assertJsonCount(2, 'data.recipe');

        $this->putJson("/api/v1/products/{$this->cappuccino->id}/recipe", ['ingredients' => [
            ['ingredient_id' => $this->beans->id, 'quantity' => 20],
        ]])->assertOk()->assertJsonCount(1, 'data.recipe')->assertJsonPath('data.recipe.0.quantity', 20);

        $this->putJson("/api/v1/products/{$this->cappuccino->id}/recipe", ['ingredients' => [
            ['ingredient_id' => $this->beans->id, 'quantity' => 0],
        ]])->assertStatus(422);
    }

    public function test_ingredient_crud_with_opening_stock_and_low_stock_filter(): void
    {
        $id = $this->postJson('/api/v1/ingredients', [
            'name' => 'Sugar', 'unit' => 'g', 'minimum_stock' => 500, 'opening_stock' => 300, 'opening_cost' => 0.001,
        ])->assertCreated()->assertJsonPath('data.current_stock', 300)->assertJsonPath('data.is_low_stock', true)->json('data.id');

        $this->assertDatabaseHas('stock_movements', ['ingredient_id' => $id, 'type' => 'opening', 'quantity' => 300]);
        $this->getJson('/api/v1/ingredients?low_stock=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Sugar');

        // Stock cannot be edited directly.
        $this->putJson("/api/v1/ingredients/$id", ['name' => 'Sugar', 'unit' => 'g', 'minimum_stock' => 100, 'opening_stock' => 999])
            ->assertStatus(422);
        $this->putJson("/api/v1/ingredients/$id", ['name' => 'White Sugar', 'unit' => 'g', 'minimum_stock' => 100])
            ->assertOk()->assertJsonPath('data.is_low_stock', false);
    }

    public function test_stock_adjustments_are_recorded(): void
    {
        $this->postJson("/api/v1/ingredients/{$this->milk->id}/adjust", ['quantity' => -200, 'note' => 'Spilled'])
            ->assertCreated()->assertJsonPath('ingredient.current_stock', 4800);

        $this->postJson("/api/v1/ingredients/{$this->milk->id}/adjust", ['quantity' => -99999, 'note' => 'Too much'])
            ->assertStatus(422);

        $this->getJson("/api/v1/stock-movements?ingredient_id={$this->milk->id}&type=adjustment")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.note', 'Spilled');
        $this->assertDatabaseHas('audit_logs', ['action' => 'stock_adjusted']);
    }

    public function test_cashier_cannot_adjust_stock(): void
    {
        $this->actingAsRole(Role::CASHIER);

        $this->postJson("/api/v1/ingredients/{$this->milk->id}/adjust", ['quantity' => 10, 'note' => 'x'])->assertForbidden();
    }
}
