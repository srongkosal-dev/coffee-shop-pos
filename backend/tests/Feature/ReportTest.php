<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/**
 * Scenario (November 2026):
 *   Nov 1  — monthly expenses recorded once: 15 + 3 + 10 + 2 = $30
 *   Nov 10 — dine-in: 2 Cappuccinos = $5.50 cash, COGS $1.17
 *            takeaway: 1 Chocolate Cake = $2.50 QR, COGS $0
 *            a third order is cancelled (must not count)
 *   Dec 5  — takeaway: 1 Cappuccino = $2.75 card, COGS $0.585
 */
class ReportTest extends TestCase
{
    use BuildsShop;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildShop();
        $this->manager = $this->actingAsRole(Role::MANAGER);
        $this->buildScenario();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buildScenario(): void
    {
        foreach (['Staff Salary' => 15, 'Electricity' => 3, 'Rent' => 10, 'Internet and Other' => 2] as $name => $amount) {
            Expense::create([
                'expense_category_id' => ExpenseCategory::where('name', $name)->value('id'),
                'user_id' => $this->manager->id, 'amount' => $amount, 'expense_date' => '2026-11-01',
            ]);
        }

        $this->travelTo(Carbon::parse('2026-11-10 09:30:00'));
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(2, [
            'order_type' => 'dine_in', 'dining_table_id' => $this->table->id,
            'payments' => [$this->cash(5.50, 10)], 'complete' => true,
        ]))->assertCreated();

        $this->travelTo(Carbon::parse('2026-11-10 14:00:00'));
        $this->postJson('/api/v1/sales', [
            'order_type' => 'takeaway', 'items' => [['product_id' => $this->cake->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $this->methodId('qr'), 'amount' => 2.50, 'reference' => 'QR-1']],
            'complete' => true,
        ])->assertCreated();

        $cancelled = $this->postJson('/api/v1/sales', $this->cappuccinoOrder(3, ['payments' => [$this->cash(8.25)], 'complete' => true]))->json('data.id');
        $this->postJson("/api/v1/sales/$cancelled/cancel", ['reason' => 'Mistake'])->assertOk();

        $this->travelTo(Carbon::parse('2026-12-05 10:00:00'));
        $this->postJson('/api/v1/sales', $this->cappuccinoOrder(1, [
            'payments' => [['payment_method_id' => $this->methodId('card'), 'amount' => 2.75]], 'complete' => true,
        ]))->assertCreated();

        $this->travelBack();
    }

    public function test_daily_report(): void
    {
        $r = $this->getJson('/api/v1/reports/daily?date=2026-11-10')->assertOk()->json('data');

        $this->assertEquals(8.00, $r['revenue']);              // cancelled order excluded
        $this->assertSame(2, $r['orders']);
        $this->assertSame(3, $r['products_sold']);             // 2 cappuccinos + 1 cake
        $this->assertEquals(['cash' => 5.5, 'qr' => 2.5, 'card' => 0], $r['payments']);
        $this->assertEquals(5.50, $r['order_types']['dine_in']['revenue']);
        $this->assertEquals(2.50, $r['order_types']['takeaway']['revenue']);
        $this->assertEquals(1.17, $r['cogs']);
        $this->assertEquals(6.83, $r['gross_profit']);
        $this->assertEquals(0, $r['expenses']);                // the monthly bills were recorded on Nov 1
        $this->assertEquals(6.83, $r['net_profit']);
        $this->assertSame(1, $r['cancelled_orders']);

        // Optional allocation is shown separately and does not touch net profit.
        $this->assertEquals(1.00, $r['prorated_allocation']['daily_allocation']);   // 30 / 30 days
        $this->assertEquals(5.83, $r['prorated_allocation']['net_after_allocation']);
    }

    public function test_daily_report_on_expense_day_shows_a_loss(): void
    {
        $r = $this->getJson('/api/v1/reports/daily?date=2026-11-01')->json('data');

        $this->assertEquals(0, $r['revenue']);
        $this->assertEquals(30, $r['expenses']);
        $this->assertEquals(-30, $r['net_profit']);
        $this->assertSame('loss', $r['result']);
    }

    public function test_monthly_report(): void
    {
        $r = $this->getJson('/api/v1/reports/monthly?month=2026-11')->assertOk()->json('data');

        $this->assertEquals(8.00, $r['revenue']);
        $this->assertEquals(1.17, $r['cogs']);
        $this->assertEquals(6.83, $r['gross_profit']);
        $this->assertEquals(30, $r['expenses']);              // counted once, not 30 × days
        $this->assertEquals(-23.17, $r['net_profit']);
        $this->assertSame('Cappuccino', $r['best_sellers'][0]['product_name']);
        $this->assertSame(2, $r['best_sellers'][0]['quantity']);
        $this->assertCount(4, $r['expense_breakdown']);
        $this->assertEquals(15, collect($r['expense_breakdown'])->firstWhere('category', 'Staff Salary')['total']);
        $this->assertSame(1, $r['order_types']['dine_in']['orders']);
        $this->assertSame(1, $r['order_types']['takeaway']['orders']);
        $this->assertCount(30, $r['daily_revenue']);
        $this->assertEquals(8.00, collect($r['daily_revenue'])->firstWhere('date', '2026-11-10')['revenue']);
    }

    public function test_monthly_expenses_are_not_counted_in_other_months(): void
    {
        $r = $this->getJson('/api/v1/reports/monthly?month=2026-12')->json('data');

        $this->assertEquals(2.75, $r['revenue']);
        $this->assertEquals(0, $r['expenses']);
        $this->assertEquals(2.16, $r['net_profit']);           // 2.75 − 0.59 (COGS 0.585 rounded)
    }

    public function test_yearly_report_and_monthly_comparison(): void
    {
        $r = $this->getJson('/api/v1/reports/yearly?year=2026')->assertOk()->json('data');

        $this->assertEquals(10.75, $r['revenue']);
        $this->assertEquals(1.76, $r['cogs']);                 // 1.17 + 0.585 = 1.755
        $this->assertEquals(30, $r['expenses']);
        $this->assertEquals(round(10.75 - 1.76, 2), $r['gross_profit']);
        $this->assertEquals(round(10.75 - 1.76 - 30, 2), $r['net_profit']);
        $this->assertSame('Cappuccino', $r['best_sellers'][0]['product_name']);
        $this->assertSame(3, $r['best_sellers'][0]['quantity']);

        $months = collect($r['monthly_comparison'])->keyBy('month');
        $this->assertCount(12, $months);
        $this->assertEquals(8.00, $months[11]['revenue']);
        $this->assertEquals(-23.17, $months[11]['net_profit']);
        $this->assertEquals(2.75, $months[12]['revenue']);
        $this->assertEquals(0, $months[1]['revenue']);
    }

    public function test_reports_validate_input_and_are_manager_only(): void
    {
        $this->getJson('/api/v1/reports/daily?date=22-11-2026')->assertStatus(422);
        $this->getJson('/api/v1/reports/monthly?month=2026-13')->assertStatus(422);

        $this->actingAsRole(Role::CASHIER);
        $this->getJson('/api/v1/reports/monthly')->assertForbidden();
    }

    public function test_dashboard_summary(): void
    {
        $this->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonStructure(['data' => ['today' => ['revenue', 'orders'], 'month' => ['revenue', 'net_profit'],
                'low_stock', 'recent_sales', 'revenue_last_7_days', 'open_orders']])
            ->assertJsonCount(7, 'data.revenue_last_7_days');
    }
}
