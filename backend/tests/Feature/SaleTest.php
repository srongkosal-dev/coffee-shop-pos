<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use BuildsShop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildShop();
        $this->actingAsRole(Role::CASHIER);
    }

    public function test_takeaway_checkout_stores_lines_with_historical_price(): void
    {
        $response = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2));

        $response->assertCreated()
            ->assertJsonPath('data.order_type', 'takeaway')
            ->assertJsonPath('data.dining_table', null)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.payment_status', 'unpaid')
            ->assertJsonPath('data.subtotal', 5.5)
            ->assertJsonPath('data.items.0.unit_price', 2.75);

        $this->assertMatchesRegularExpression('/^INV-\d{8}-\d{6}$/', $response->json('data.invoice_number'));

        // Changing the menu price later does not change the old sale.
        $this->cappuccino->update(['price' => 3.50]);
        $this->assertDatabaseHas('sale_details', ['product_name' => 'Cappuccino', 'unit_price' => 2.75, 'line_total' => 5.50]);
    }

    public function test_takeaway_order_cannot_have_a_table(): void
    {
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1, ['dining_table_id' => $this->table->id]))
            ->assertStatus(422)->assertJsonValidationErrors('dining_table_id');
    }

    public function test_dine_in_requires_a_table(): void
    {
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1, ['order_type' => 'dine_in']))
            ->assertStatus(422)->assertJsonValidationErrors('dining_table_id');
    }

    public function test_dine_in_occupies_the_table_and_completion_frees_it(): void
    {
        $sale = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1, [
            'order_type' => 'dine_in', 'dining_table_id' => $this->table->id, 'payments' => [$this->cash(2.75)],
        ]))->assertCreated()->assertJsonPath('data.dining_table.table_number', 'T1')->json('data');

        $this->assertSame(DiningTable::OCCUPIED, $this->table->fresh()->status);

        // A second dine-in order cannot use the occupied table.
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1, ['order_type' => 'dine_in', 'dining_table_id' => $this->table->id]))
            ->assertStatus(422);

        $this->patchJson("/api/v1/sales/{$sale['id']}/status", ['status' => 'completed'])->assertOk();
        $this->assertSame(DiningTable::AVAILABLE, $this->table->fresh()->status);
    }

    public function test_discount_by_percent_and_amount(): void
    {
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2, ['discount_type' => 'percent', 'discount_value' => 10]))
            ->assertJsonPath('data.discount_amount', 0.55)->assertJsonPath('data.total_amount', 4.95);

        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2, ['discount_type' => 'amount', 'discount_value' => 1]))
            ->assertJsonPath('data.total_amount', 4.5);

        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1, ['discount_value' => 10]))->assertStatus(422);
    }

    public function test_unavailable_product_cannot_be_sold(): void
    {
        $this->cappuccino->update(['is_available' => false]);

        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1))->assertStatus(422);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_status_flow_and_completion_requires_full_payment(): void
    {
        $id = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1))->json('data.id');

        $this->patchJson("/api/v1/sales/$id/status", ['status' => 'preparing'])->assertJsonPath('data.status', 'preparing');
        $this->patchJson("/api/v1/sales/$id/status", ['status' => 'ready'])->assertJsonPath('data.status', 'ready');

        // Not paid yet → cannot complete.
        $this->patchJson("/api/v1/sales/$id/status", ['status' => 'completed'])->assertStatus(422);

        $this->postJson("/api/v1/sales/$id/payments", $this->cash(2.75, 5))->assertCreated()
            ->assertJsonPath('payment.change_amount', 2.25)
            ->assertJsonPath('sale.payment_status', 'paid');

        $this->patchJson("/api/v1/sales/$id/status", ['status' => 'completed'])->assertOk()->assertJsonPath('data.status', 'completed');

        // Going backwards is not allowed.
        $this->patchJson("/api/v1/sales/$id/status", ['status' => 'preparing'])->assertStatus(422);
    }

    public function test_cashier_cannot_cancel_but_manager_can(): void
    {
        $id = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1))->json('data.id');

        $this->postJson("/api/v1/sales/$id/cancel")->assertForbidden();

        $this->actingAsRole(Role::MANAGER);
        $this->postJson("/api/v1/sales/$id/cancel", ['reason' => 'Customer left'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.cancel_reason', 'Customer left');
    }

    public function test_sales_history_filters(): void
    {
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1));
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1, ['order_type' => 'dine_in', 'dining_table_id' => $this->table->id]));

        $this->getJson('/api/v1/sales')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/sales?order_type=dine_in')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/sales?open=1')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/sales?date_from='.now()->toDateString())->assertJsonCount(2, 'data');
    }

    public function test_cashier_does_not_see_cost(): void
    {
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1))->assertJsonMissingPath('data.total_cost');
    }
}
