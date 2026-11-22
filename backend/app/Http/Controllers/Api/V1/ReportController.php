<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports)
    {
    }

    /** GET /reports/daily?date=2026-11-22 (default today) */
    public function daily(Request $request): JsonResponse
    {
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        return response()->json(['data' => $this->reports->daily($data['date'] ?? now()->toDateString())]);
    }

    /** GET /reports/monthly?month=2026-11 (default this month) */
    public function monthly(Request $request): JsonResponse
    {
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        return response()->json(['data' => $this->reports->monthly($data['month'] ?? now()->format('Y-m'))]);
    }

    /** GET /reports/yearly?year=2026 (default this year) */
    public function yearly(Request $request): JsonResponse
    {
        $data = $request->validate(['year' => ['nullable', 'integer', 'min:2000', 'max:2100']]);

        return response()->json(['data' => $this->reports->yearly((int) ($data['year'] ?? now()->year))]);
    }
}
