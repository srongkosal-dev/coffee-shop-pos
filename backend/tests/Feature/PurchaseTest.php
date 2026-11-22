<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Supplier;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use BuildsShop;

    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();
        // Beans: 1000 g at $0.02/g
        $this->buildShop(beansStock: 1000, milkStock: 5000);
        $this->supplier = Supplier::create(['name' => 'Bean Co.']);
        $this->actingAsRole(Role::MANAGER);
    }

    private function createPurchase(float $qty = 1000, float $cost = 0.03): array
    {
        return $this->postJson('/api/v1/purchases', [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'items' => [['ingredient_id' => $this->beans->id, 'quantity' => $qty, 'unit_cost' => $cost]],
        ])->assertCreated()->json('data');
    }

    public function test_creating_a_purchase_does_not_change_stock(): void
    {
        $purchase = $this->createPurchase(1000, 0.03);

        $this->assertSame('ordered', $purchase['status']);
        $this->assertEquals(30, $purchase['total_amount']);
        $this->assertMatchesRegularExpression('/^PO-\d{8}-\d{5}$/', $purchase['purchase_number']);
        $this->assertEquals(1000, (float) $this->beans->fresh()->current_stock);
    }

    public function test_receiving_adds_stock_and_updates_weighted_average_cost(): void
    {
        $purchase = $this->createPurchase(1000, 0.03);

        $this->postJson("/api/v1/purchases/{$purchase['id']}/receive")->assertOk()->assertJsonPath('data.status', 'received');

        $beans = $this->beans->fresh();
        $this->assertEquals(2000, (float) $beans->current_stock);
        // (1000 × 0.02 + 1000 × 0.03) / 2000 = 0.025
        $this->assertEquals(0.025, (float) $beans->average_cost);
        $this->assertDatabaseHas('stock_movements', ['ingredient_id' => $beans->id, 'type' => 'purchase', 'quantity' => 1000, 'unit_cost' => 0.03, 'balance_after' => 2000]);
    }

    public function test_a_purchase_cannot_be_received_twice(): void
    {
        $purchase = $this->createPurchase();
        $this->postJson("/api/v1/purchases/{$purchase['id']}/receive")->assertOk();

        $this->postJson("/api/v1/purchases/{$purchase['id']}/receive")->assertStatus(422);
        $this->assertEquals(2000, (float) $this->beans->fresh()->current_stock);
    }

    public function test_ordered_purchase_can_be_edited_or_cancelled_but_received_cannot(): void
    {
        $purchase = $this->createPurchase(1000, 0.03);

        $this->putJson("/api/v1/purchases/{$purchase['id']}", [
            'supplier_id' => $this->supplier->id, 'purchase_date' => now()->toDateString(),
            'items' => [
                ['ingredient_id' => $this->beans->id, 'quantity' => 500, 'unit_cost' => 0.03],
                ['ingredient_id' => $this->milk->id, 'quantity' => 2000, 'unit_cost' => 0.0014],
            ],
        ])->assertOk()->assertJsonPath('data.total_amount', 17.8)->assertJsonCount(2, 'data.items');

        $other = $this->createPurchase();
        $this->postJson("/api/v1/purchases/{$other['id']}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->postJson("/api/v1/purchases/{$other['id']}/receive")->assertStatus(422);

        $this->postJson("/api/v1/purchases/{$purchase['id']}/receive")->assertOk();
        $this->putJson("/api/v1/purchases/{$purchase['id']}", [
            'supplier_id' => $this->supplier->id, 'purchase_date' => now()->toDateString(),
            'items' => [['ingredient_id' => $this->beans->id, 'quantity' => 1, 'unit_cost' => 1]],
        ])->assertStatus(422);
    }

    public function test_purchase_history_filters(): void
    {
        $this->createPurchase();
        $received = $this->createPurchase();
        $this->postJson("/api/v1/purchases/{$received['id']}/receive");

        $this->getJson('/api/v1/purchases')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/purchases?status=received')->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/purchases?supplier_id={$this->supplier->id}")->assertJsonCount(2, 'data');
    }

    public function test_purchase_validation(): void
    {
        $this->postJson('/api/v1/purchases', [
            'supplier_id' => $this->supplier->id, 'purchase_date' => now()->toDateString(),
            'items' => [['ingredient_id' => $this->beans->id, 'quantity' => 0, 'unit_cost' => -1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.quantity', 'items.0.unit_cost']);
    }

    public function test_supplier_crud(): void
    {
        $id = $this->postJson('/api/v1/suppliers', ['name' => 'Milk Farm', 'phone' => '012 000 000'])
            ->assertCreated()->json('data.id');
        $this->putJson("/api/v1/suppliers/$id", ['name' => 'Milk Farm Ltd'])->assertJsonPath('data.name', 'Milk Farm Ltd');
        $this->getJson('/api/v1/suppliers?search=Milk')->assertJsonCount(1, 'data');
        $this->deleteJson("/api/v1/suppliers/$id")->assertNoContent();

        // Supplier with purchases cannot be deleted.
        $this->createPurchase();
        $this->deleteJson("/api/v1/suppliers/{$this->supplier->id}")->assertStatus(422);
    }
}
