<?php

namespace Tests\Feature;

use App\Models\ExpenseCategory;
use App\Models\Role;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsRole(Role::MANAGER);
    }

    private function categoryId(string $name): int
    {
        return ExpenseCategory::where('name', $name)->value('id');
    }

    /** The spec's example month: 15 + 3 + 10 + 2 = $30, each recorded once. */
    private function recordExampleMonth(string $date = '2026-11-01'): void
    {
        foreach (['Staff Salary' => 15, 'Electricity' => 3, 'Rent' => 10, 'Internet and Other' => 2] as $name => $amount) {
            $this->postJson('/api/v1/expenses', [
                'expense_category_id' => $this->categoryId($name), 'amount' => $amount,
                'expense_date' => $date, 'description' => "$name for November",
            ])->assertCreated();
        }
    }

    public function test_expense_crud(): void
    {
        $id = $this->postJson('/api/v1/expenses', [
            'expense_category_id' => $this->categoryId('Electricity'), 'amount' => 3,
            'expense_date' => '2026-11-05', 'reference' => 'EDC-1101',
        ])->assertCreated()->assertJsonPath('data.category.name', 'Electricity')->json('data.id');

        $this->putJson("/api/v1/expenses/$id", [
            'expense_category_id' => $this->categoryId('Electricity'), 'amount' => 3.4, 'expense_date' => '2026-11-05',
        ])->assertOk()->assertJsonPath('data.amount', 3.4);

        $this->getJson("/api/v1/expenses/$id")->assertOk();
        $this->deleteJson("/api/v1/expenses/$id")->assertNoContent();
    }

    public function test_monthly_total_counts_each_expense_once(): void
    {
        $this->recordExampleMonth('2026-11-01');

        $this->getJson('/api/v1/expenses?month=2026-11')
            ->assertOk()->assertJsonCount(4, 'data')->assertJsonPath('summary.total_amount', 30);

        // Not repeated in other months.
        $this->getJson('/api/v1/expenses?month=2026-12')->assertJsonPath('summary.total_amount', 0);
        // Not spread over days: a single other day of the month has no expenses.
        $this->getJson('/api/v1/expenses?date_from=2026-11-15&date_to=2026-11-15')->assertJsonPath('summary.total_amount', 0);
    }

    public function test_filters_by_category_and_date_range(): void
    {
        $this->recordExampleMonth('2026-11-01');

        $this->getJson('/api/v1/expenses?category_id='.$this->categoryId('Rent'))
            ->assertJsonCount(1, 'data')->assertJsonPath('summary.total_amount', 10);
        $this->getJson('/api/v1/expenses?date_from=2026-11-01&date_to=2026-11-30')->assertJsonPath('summary.total_amount', 30);
    }

    public function test_expense_validation(): void
    {
        $this->postJson('/api/v1/expenses', ['expense_category_id' => $this->categoryId('Rent'), 'amount' => 0, 'expense_date' => 'not-a-date'])
            ->assertStatus(422)->assertJsonValidationErrors(['amount', 'expense_date']);
    }

    public function test_expense_categories_are_configurable(): void
    {
        $id = $this->postJson('/api/v1/expense-categories', ['name' => 'Cleaning'])->assertCreated()->json('data.id');
        $this->putJson("/api/v1/expense-categories/$id", ['name' => 'Cleaning Supplies'])->assertJsonPath('data.name', 'Cleaning Supplies');
        $this->getJson('/api/v1/expense-categories')->assertJsonCount(5, 'data');
        $this->deleteJson("/api/v1/expense-categories/$id")->assertNoContent();
    }

    public function test_cashier_cannot_see_expenses(): void
    {
        $this->actingAsRole(Role::CASHIER);
        $this->getJson('/api/v1/expenses')->assertForbidden();
    }
}
