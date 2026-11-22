<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Expenses are recorded once, on their accounting date (expense_date).
 * Nothing here repeats or spreads an expense over days.
 */
class ExpenseController extends Controller
{
    /**
     * GET /expenses?category_id=&month=2026-11&date_from=&date_to=&search=
     * Also returns the total of all matching expenses.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $query = $this->filtered($request);
        $total = (float) (clone $query)->sum('amount');

        $page = $query->with('category', 'user')
            ->orderByDesc('expense_date')->orderByDesc('id')
            ->paginate($request->integer('per_page', 15));

        return ExpenseResource::collection($page)->additional([
            'summary' => ['total_amount' => round($total, 2)],
        ])->response();
    }

    public function store(ExpenseRequest $request): JsonResponse
    {
        $expense = Expense::create($request->validated() + ['user_id' => $request->user()->id]);
        AuditLogger::log('created', $expense, null, $expense->toArray());

        return (new ExpenseResource($expense->load('category', 'user')))->response()->setStatusCode(201);
    }

    public function show(Expense $expense): ExpenseResource
    {
        return new ExpenseResource($expense->load('category', 'user'));
    }

    public function update(ExpenseRequest $request, Expense $expense): ExpenseResource
    {
        $expense->update($request->validated());
        AuditLogger::changes('updated', $expense);

        return new ExpenseResource($expense->load('category', 'user'));
    }

    public function destroy(Expense $expense): JsonResponse
    {
        AuditLogger::log('deleted', $expense, $expense->toArray());
        $expense->delete();

        return response()->json(null, 204);
    }

    private function filtered(Request $request): Builder
    {
        return Expense::query()
            ->when($request->category_id, fn ($q, $id) => $q->where('expense_category_id', $id))
            ->when($request->month, function ($q, $month) {
                $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
                $q->whereBetween('expense_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
            })
            ->when($request->date_from, fn ($q, $d) => $q->where('expense_date', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->where('expense_date', '<=', $d))
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w->where('description', 'like', "%$s%")->orWhere('reference', 'like', "%$s%")));
    }
}
