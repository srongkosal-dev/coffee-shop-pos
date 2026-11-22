<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Sale;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use BuildsShop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildShop();
        $this->actingAsRole(Role::CASHIER);
    }

    public function test_cash_payment_calculates_change(): void
    {
        $sale = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2, [
            'payments' => [$this->cash(5.50, 10)], 'complete' => true,
        ]))->assertCreated()->json('data');

        $this->assertSame('paid', $sale['payment_status']);
        $this->assertSame('completed', $sale['status']);
        $this->assertEquals(4.5, $sale['change_amount']);
        $this->assertEquals(10, $sale['payments'][0]['amount_received']);
    }

    public function test_cash_received_must_cover_the_amount(): void
    {
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2, ['payments' => [$this->cash(5.50, 5)]]))
            ->assertStatus(422);
        $this->assertDatabaseCount('sales', 0);   // whole checkout rolled back
    }

    public function test_split_payment_cash_qr_card(): void
    {
        // Total 2 × 2.75 + cake 2.50 = 8.00
        $order = [
            'order_type' => 'takeaway',
            'items' => [
                ['product_id' => $this->cappuccino->id, 'quantity' => 2],
                ['product_id' => $this->cake->id, 'quantity' => 1],
            ],
        ];
        $id = $this->postJson('/api/v1/sales', $order)->assertJsonPath('data.total_amount', 8)->json('data.id');

        $this->postJson("/api/v1/sales/$id/payments", $this->cash(3))->assertJsonPath('sale.payment_status', 'partial');
        $this->postJson("/api/v1/sales/$id/payments", ['payment_method_id' => $this->methodId('qr'), 'amount' => 2.5, 'reference' => 'KHQR-123'])
            ->assertJsonPath('sale.payment_status', 'partial')
            ->assertJsonPath('sale.balance_due', 2.5);
        $this->postJson("/api/v1/sales/$id/payments", ['payment_method_id' => $this->methodId('card'), 'amount' => 2.5, 'reference' => 'CARD-9'])
            ->assertJsonPath('sale.payment_status', 'paid')
            ->assertJsonPath('sale.balance_due', 0);

        $this->assertSame(3, Sale::find($id)->payments()->count());
    }

    public function test_split_payments_cannot_exceed_the_total(): void
    {
        $id = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2))->json('data.id');   // 5.50

        $this->postJson("/api/v1/sales/$id/payments", $this->cash(3))->assertCreated();
        $this->postJson("/api/v1/sales/$id/payments", ['payment_method_id' => $this->methodId('qr'), 'amount' => 3])
            ->assertStatus(422);

        $this->assertEquals(2.5, Sale::find($id)->balanceDue());
    }

    public function test_sale_is_paid_only_when_payments_equal_total(): void
    {
        $id = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2, ['payments' => [$this->cash(5)]]))->json('data.id');

        $sale = Sale::find($id);
        $this->assertSame('partial', $sale->payment_status);

        // Completing a partly paid sale is refused.
        $this->patchJson("/api/v1/sales/$id/status", ['status' => 'completed'])->assertStatus(422);
    }

    public function test_failed_payment_does_not_count(): void
    {
        $id = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1))->json('data.id');

        $this->postJson("/api/v1/sales/$id/payments", ['payment_method_id' => $this->methodId('card'), 'amount' => 2.75, 'status' => 'failed'])
            ->assertCreated()->assertJsonPath('sale.payment_status', 'unpaid');
    }

    public function test_cancelling_voids_payments_and_payment_history_lists_them(): void
    {
        $id = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1, ['payments' => [$this->cash(2.75)]]))->json('data.id');

        $this->getJson('/api/v1/payments?method=cash')->assertOk()->assertJsonCount(1, 'data');

        $this->actingAsRole(Role::MANAGER);
        $this->postJson("/api/v1/sales/$id/cancel")->assertOk()->assertJsonPath('data.payment_status', 'unpaid');
        $this->assertDatabaseHas('payments', ['sale_id' => $id, 'status' => 'void']);

        // A cancelled sale cannot take new payments.
        $this->postJson("/api/v1/sales/$id/payments", $this->cash(2.75))->assertStatus(422);
    }
}
