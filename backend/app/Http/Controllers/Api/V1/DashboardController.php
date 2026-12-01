<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\IngredientResource;
use App\Http\Resources\SaleResource;
use App\Models\Ingredient;
use App\Models\Sale;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private ReportService $reports)
    {
    }

    /** GET /dashboard — everything the dashboard page needs in one call. */
    public function index(): JsonResponse
    {
        $now = CarbonImmutable::now();
        $today = $this->reports->summary($now->startOfDay(), $now->endOfDay());
        $month = $this->reports->summary($now->startOfMonth(), $now->endOfMonth());

        // Revenue for the last 7 days (chart).
        $last7 = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $now->subDays($i);
            $last7[] = [
                'date' => $day->toDateString(),
                'label' => $day->format('D'),
                'revenue' => $this->reports->summary($day->startOfDay(), $day->endOfDay())['revenue'],
            ];
        }

        // Top-selling products over the last 30 days (donut chart): the top 5, plus "others".
        $last30 = $this->reports->summary($now->subDays(29)->startOfDay(), $now->endOfDay())['products'];
        $topProducts = [
            'items' => $last30->take(5)->values(),
            'others_quantity' => (int) $last30->slice(5)->sum('quantity'),
            'others_revenue' => round((float) $last30->slice(5)->sum('revenue'), 2),
            'total_quantity' => (int) $last30->sum('quantity'),
        ];

        return response()->json(['data' => [
            'today' => [
                'revenue' => $today['revenue'],
                'orders' => $today['orders'],
                'gross_profit' => $today['gross_profit'],
            ],
            'month' => [
                'revenue' => $month['revenue'],
                'cogs' => $month['cogs'],
                'expenses' => $month['expenses'],
                'net_profit' => $month['net_profit'],
            ],
            'open_orders' => Sale::whereIn('status', [Sale::PENDING, Sale::PREPARING, Sale::READY])->count(),
            'low_stock' => IngredientResource::collection(Ingredient::lowStock()->where('is_active', true)->orderBy('name')->get()),
            'recent_sales' => SaleResource::collection(Sale::with('diningTable', 'user', 'payments.paymentMethod')->latest('id')->take(8)->get()),
            'revenue_last_7_days' => $last7,
            'best_sellers_this_month' => $month['best_sellers'],
            'top_products_30_days' => $topProducts,
        ]]);
    }
}
