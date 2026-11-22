<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\DiningTableRequest;
use App\Http\Resources\DiningTableResource;
use App\Models\DiningTable;
use App\Models\Sale;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DiningTableController extends Controller
{
    /** GET /dining-tables?status=available&active=1 */
    public function index(Request $request): AnonymousResourceCollection
    {
        $tables = DiningTable::query()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->boolean('active'), fn ($q) => $q->where('is_active', true))
            ->orderBy('table_number')
            ->get();

        return DiningTableResource::collection($tables);
    }

    public function store(DiningTableRequest $request): JsonResponse
    {
        $table = DiningTable::create($request->validated());
        AuditLogger::log('created', $table, null, $table->toArray());

        return (new DiningTableResource($table))->response()->setStatusCode(201);
    }

    public function update(DiningTableRequest $request, DiningTable $diningTable): DiningTableResource|JsonResponse
    {
        $data = $request->validated();

        // Do not free a table while an open dine-in order is still using it.
        if (($data['status'] ?? null) === DiningTable::AVAILABLE && $this->hasOpenOrder($diningTable)) {
            return response()->json(['message' => 'This table still has an open order. Complete or cancel it first.'], 422);
        }

        $diningTable->update($data);
        AuditLogger::changes('updated', $diningTable);

        return new DiningTableResource($diningTable);
    }

    public function destroy(DiningTable $diningTable): JsonResponse
    {
        if ($diningTable->sales()->exists()) {
            return response()->json(['message' => 'This table has sales history. Mark it inactive instead.'], 422);
        }

        AuditLogger::log('deleted', $diningTable, $diningTable->toArray());
        $diningTable->delete();

        return response()->json(null, 204);
    }

    private function hasOpenOrder(DiningTable $table): bool
    {
        return $table->sales()->whereNotIn('status', [Sale::COMPLETED, Sale::CANCELLED])->exists();
    }
}
