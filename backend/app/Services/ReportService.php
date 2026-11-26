<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleDetail;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Financial reports.
 *
 *   Revenue      = total of COMPLETED sales (cancelled sales are excluded)
 *   COGS         = cost of the ingredients those sales actually used,
 *                  at the cost saved when each sale was completed
 *   Gross profit = Revenue − COGS
 *   Expenses     = expenses whose expense_date is inside the period (each counted once)
 *   Net profit   = Gross profit − Expenses
 */
class ReportService
{
    /** Daily report for one date (Y-m-d). */
    public function daily(string $date): array
    {
        $day = CarbonImmutable::parse($date)->startOfDay();
        $report = $this->summary($day, $day->endOfDay());

        // Optional management view: this month's expenses spread evenly over
        // its days. Informational only — it is NOT a recorded expense and does
        // not change the real net profit above.
        $monthExpenses = $this->expenseTotal($day->startOfMonth(), $day->endOfMonth());
        $allocation = round($monthExpenses / $day->daysInMonth, 2);

        $report['prorated_allocation'] = [
            'note' => 'Informational only: this month\'s recorded expenses divided by the days in the month. Not included in net profit.',
            'month_expenses' => $monthExpenses,
            'days_in_month' => $day->daysInMonth,
            'daily_allocation' => $allocation,
            'net_after_allocation' => round($report['gross_profit'] - $allocation, 2),
        ];

        return ['period' => ['type' => 'daily', 'date' => $day->toDateString()]] + $report;
    }

    /** Monthly report for a month (Y-m). */
    public function monthly(string $month): array
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        $end = $start->endOfMonth();
        $report = $this->summary($start, $end);

        // Revenue per day, for the chart.
        $byDay = [];
        foreach ($this->completedSales($start, $end)->get(['completed_at', 'total_amount', 'total_cost']) as $sale) {
            $key = $sale->completed_at->format('Y-m-d');
            $byDay[$key] = ($byDay[$key] ?? 0) + (float) $sale->total_amount;
        }
        $daily = [];
        for ($d = $start; $d->lte($end); $d = $d->addDay()) {
            $daily[] = ['date' => $d->toDateString(), 'revenue' => round($byDay[$d->toDateString()] ?? 0, 2)];
        }
        $report['daily_revenue'] = $daily;

        return ['period' => ['type' => 'monthly', 'month' => $start->format('Y-m'), 'from' => $start->toDateString(), 'to' => $end->toDateString()]] + $report;
    }

    /** Yearly report with a month-by-month comparison. */
    public function yearly(int $year): array
    {
        $start = CarbonImmutable::create($year, 1, 1)->startOfDay();
        $end = $start->endOfYear();
        $report = $this->summary($start, $end);

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = ['month' => $m, 'label' => $start->setMonth($m)->format('M'), 'revenue' => 0.0, 'cogs' => 0.0, 'expenses' => 0.0, 'orders' => 0];
        }
        foreach ($this->completedSales($start, $end)->get(['completed_at', 'total_amount', 'total_cost']) as $sale) {
            $m = (int) $sale->completed_at->format('n');
            $months[$m]['revenue'] += (float) $sale->total_amount;
            $months[$m]['cogs'] += (float) $sale->total_cost;
            $months[$m]['orders']++;
        }
        foreach (Expense::whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])->get(['expense_date', 'amount']) as $expense) {
            $months[(int) $expense->expense_date->format('n')]['expenses'] += (float) $expense->amount;
        }

        $report['monthly_comparison'] = array_values(array_map(function ($row) {
            $row['revenue'] = round($row['revenue'], 2);
            $row['cogs'] = round($row['cogs'], 2);
            $row['expenses'] = round($row['expenses'], 2);
            $row['gross_profit'] = round($row['revenue'] - $row['cogs'], 2);
            $row['net_profit'] = round($row['gross_profit'] - $row['expenses'], 2);

            return $row;
        }, $months));

        return ['period' => ['type' => 'yearly', 'year' => $year]] + $report;
    }

    /** The figures every report shares, for any period. */
    public function summary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $sales = $this->completedSales($from, $to);

        $totals = (clone $sales)->selectRaw('COUNT(*) as orders, COALESCE(SUM(total_amount),0) as revenue, COALESCE(SUM(total_cost),0) as cogs, COALESCE(SUM(discount_amount),0) as discounts')->first();
        $revenue = round((float) $totals->revenue, 2);
        $cogs = round((float) $totals->cogs, 2);
        $gross = round($revenue - $cogs, 2);
        $expenses = $this->expenseTotal($from, $to);

        // Dine-in vs takeaway.
        $byType = (clone $sales)->groupBy('order_type')
            ->selectRaw('order_type, COUNT(*) as orders, SUM(total_amount) as revenue')->get()->keyBy('order_type');
        $orderTypes = [];
        foreach ([Sale::DINE_IN, Sale::TAKEAWAY] as $type) {
            $orderTypes[$type] = [
                'orders' => (int) ($byType[$type]->orders ?? 0),
                'revenue' => round((float) ($byType[$type]->revenue ?? 0), 2),
            ];
        }

        // Payments by method (successful payments of the completed sales).
        $saleIds = (clone $sales)->select('id');
        $byMethod = Payment::query()
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->whereIn('payments.sale_id', $saleIds)
            ->where('payments.status', Payment::SUCCESS)
            ->groupBy('payment_methods.code')
            ->selectRaw('payment_methods.code as code, SUM(payments.amount) as total')
            ->pluck('total', 'code');
        $payments = [];
        foreach (['cash', 'qr', 'card'] as $code) {
            $payments[$code] = round((float) ($byMethod[$code] ?? 0), 2);
        }

        // Cash kept in the drawer, by currency (what the cashier should count).
        $cash = Payment::query()
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->whereIn('payments.sale_id', (clone $sales)->select('id'))
            ->where('payments.status', Payment::SUCCESS)
            ->where('payment_methods.code', 'cash')
            ->groupBy('payments.currency')
            ->selectRaw('payments.currency as currency, SUM(payments.amount) as usd, SUM(payments.amount_khr) as khr')
            ->get()->keyBy('currency');
        $cashDrawer = [
            'usd' => round((float) ($cash['USD']->usd ?? 0), 2),
            'khr' => (int) ($cash['KHR']->khr ?? 0),
            'khr_in_usd' => round((float) ($cash['KHR']->usd ?? 0), 2),
        ];

        // Products sold, best sellers first.
        $products = SaleDetail::query()
            ->whereIn('sale_id', (clone $sales)->select('id'))
            ->groupBy('product_id', 'product_name')
            ->selectRaw('product_id, product_name, SUM(quantity) as quantity, SUM(line_total) as revenue, SUM(line_cost) as cost')
            ->orderByDesc('quantity')
            ->get()
            ->map(fn ($row) => [
                'product_id' => (int) $row->product_id,
                'product_name' => $row->product_name,
                'quantity' => (int) $row->quantity,
                'revenue' => round((float) $row->revenue, 2),
                'cost' => round((float) $row->cost, 2),
            ])->values();

        // Expenses per category.
        $breakdown = Expense::query()
            ->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            ->whereBetween('expenses.expense_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('expense_categories.name')
            ->selectRaw('expense_categories.name as category, SUM(expenses.amount) as total')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['category' => $row->category, 'total' => round((float) $row->total, 2)]);

        return [
            'revenue' => $revenue,
            'orders' => (int) $totals->orders,
            'average_order_value' => $totals->orders ? round($revenue / $totals->orders, 2) : 0,
            'discounts' => round((float) $totals->discounts, 2),
            'cogs' => $cogs,
            'gross_profit' => $gross,
            'expenses' => $expenses,
            'net_profit' => round($gross - $expenses, 2),
            'result' => $gross - $expenses >= 0 ? 'profit' : 'loss',
            'payments' => $payments,
            'cash_drawer' => $cashDrawer,
            'order_types' => $orderTypes,
            'products_sold' => $products->sum('quantity'),
            'products' => $products,
            'best_sellers' => $products->take(5)->values(),
            'expense_breakdown' => $breakdown,
            'cancelled_orders' => Sale::where('status', Sale::CANCELLED)->whereBetween('cancelled_at', [$from, $to])->count(),
        ];
    }

    public function expenseTotal(CarbonImmutable $from, CarbonImmutable $to): float
    {
        return round((float) Expense::whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])->sum('amount'), 2);
    }

    private function completedSales(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Sale::query()
            ->where('status', Sale::COMPLETED)
            ->whereBetween('completed_at', [$from, $to]);
    }
}
