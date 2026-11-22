<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => ExpenseCategory::withCount('expenses')->orderBy('name')->get()
                ->map(fn ($c) => $c->only('id', 'name', 'description', 'is_active', 'expenses_count')),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $category = ExpenseCategory::create($this->validated($request));
        AuditLogger::log('created', $category, null, $category->toArray());

        return response()->json(['data' => $category->only('id', 'name', 'description', 'is_active')], 201);
    }

    public function update(Request $request, ExpenseCategory $expenseCategory): JsonResponse
    {
        $expenseCategory->update($this->validated($request, $expenseCategory->id));
        AuditLogger::changes('updated', $expenseCategory);

        return response()->json(['data' => $expenseCategory->only('id', 'name', 'description', 'is_active')]);
    }

    public function destroy(ExpenseCategory $expenseCategory): JsonResponse
    {
        if ($expenseCategory->expenses()->exists()) {
            return response()->json(['message' => 'This category has expenses. Mark it inactive instead.'], 422);
        }
        $expenseCategory->delete();

        return response()->json(null, 204);
    }

    private function validated(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('expense_categories')->ignore($id)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
