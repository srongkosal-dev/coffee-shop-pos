<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Sale;
use App\Models\Setting;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/**
 * Riel + dollar payments. Rate 4,100 riel per $1, rounded to 100 riel.
 * 2 Cappuccinos = $5.50 = 22,550 riel → 22,600 riel.
 */
class CurrencyTest extends TestCase
{
    use BuildsShop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildShop();
        $this->actingAsRole(Role::CASHIER);
    }

    private function riel(float $amount, ?float $received = null, string $method = 'cash'): array
    {
        return ['payment_method_id' => $this->methodId($method), 'currency' => 'KHR', 'amount' => $amount, 'amount_received' => $received ?? $amount];
    }

    public function test_sale_shows_total_in_riel_rounded_to_100(): void
    {
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2))
            ->assertCreated()
            ->assertJsonPath('data.exchange_rate', 4100)
            ->assertJsonPath('data.total_khr', 22600)
            ->assertJsonPath('data.balance_due_khr', 22600);
    }

    public function test_pay_in_riel_with_change_in_riel(): void
    {
        $sale = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2, [
            'payments' => [$this->riel(22600, 50000)], 'complete' => true,
        ]))->assertCreated()->json('data');

        $this->assertSame('paid', $sale['payment_status']);
        $this->assertSame('completed', $sale['status']);
        $p = $sale['payments'][0];
        $this->assertSame('KHR', $p['currency']);
        $this->assertEquals(5.50, $p['amount']);          // settles the dollar bill exactly
        $this->assertSame(22600, $p['amount_khr']);
        $this->assertSame(50000, $p['received_khr']);
        $this->assertSame(27400, $p['change_khr']);
    }

    public function test_split_dollars_and_riel(): void
    {
        $id = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2))->json('data.id');

        $this->postJson("/api/v1/sales/$id/payments", $this->cash(3, 5))->assertJsonPath('sale.balance_due_khr', 10300);  // $2.50
        $this->postJson("/api/v1/sales/$id/payments", $this->riel(10300, 20000))
            ->assertCreated()
            ->assertJsonPath('sale.payment_status', 'paid')
            ->assertJsonPath('payment.change_khr', 9700);

        $this->patchJson("/api/v1/sales/$id/status", ['status' => 'completed'])->assertOk();
    }

    public function test_partial_riel_payment_converts_to_dollars(): void
    {
        $id = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2))->json('data.id');

        $this->postJson("/api/v1/sales/$id/payments", $this->riel(4100))
            ->assertJsonPath('payment.amount', 1)
            ->assertJsonPath('sale.payment_status', 'partial')
            ->assertJsonPath('sale.balance_due', 4.5);
    }

    public function test_riel_more_than_the_balance_is_refused(): void
    {
        $id = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2))->json('data.id');

        $this->postJson("/api/v1/sales/$id/payments", $this->riel(30000))->assertStatus(422);
        $this->postJson("/api/v1/sales/$id/payments", $this->riel(22600, 20000))->assertStatus(422);   // received less than amount
    }

    public function test_riel_qr_payment_has_no_change(): void
    {
        $id = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1))->json('data.id');   // $2.75 = 11,275 → 11,300

        $this->postJson("/api/v1/sales/$id/payments", ['payment_method_id' => $this->methodId('qr'), 'currency' => 'KHR', 'amount' => 11300, 'reference' => 'KHQR-1'])
            ->assertJsonPath('sale.payment_status', 'paid')
            ->assertJsonPath('payment.change_khr', null);
    }

    public function test_sale_keeps_its_rate_when_the_setting_changes(): void
    {
        $id = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2))->json('data.id');
        Setting::put('exchange_rate', '4000');

        // The open sale still uses 4,100: 22,600 riel pays it off.
        $this->postJson("/api/v1/sales/$id/payments", $this->riel(22600))->assertJsonPath('sale.payment_status', 'paid');
        $this->assertEquals(4100, (float) Sale::find($id)->exchange_rate);

        // A new sale uses the new rate: $5.50 × 4,000 = 22,000.
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2))->assertJsonPath('data.total_khr', 22000);
    }

    public function test_admin_sets_the_rate(): void
    {
        $this->actingAsRole(Role::ADMIN);

        $this->putJson('/api/v1/settings', ['shop_name' => 'Shop', 'currency_symbol' => '$', 'exchange_rate' => 4050, 'khr_rounding' => 100])
            ->assertOk()->assertJsonPath('data.exchange_rate', '4050');
        $this->putJson('/api/v1/settings', ['shop_name' => 'Shop', 'currency_symbol' => '$', 'exchange_rate' => 0, 'khr_rounding' => 100])
            ->assertStatus(422);
    }

    public function test_daily_report_counts_cash_by_currency(): void
    {
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2, ['payments' => [$this->riel(22600, 50000)], 'complete' => true]));
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1, ['payments' => [$this->cash(2.75, 5)], 'complete' => true]));

        $this->actingAsRole(Role::MANAGER);
        $this->getJson('/api/v1/reports/daily')
            ->assertJsonPath('data.cash_drawer.usd', 2.75)
            ->assertJsonPath('data.cash_drawer.khr', 22600)
            ->assertJsonPath('data.cash_drawer.khr_in_usd', 5.5)
            ->assertJsonPath('data.payments.cash', 8.25);
    }
}
