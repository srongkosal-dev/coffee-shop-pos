<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\IngredientResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function __construct(private InventoryService $inventory)
    {
    }

    /** GET /stock-movements?ingredient_id=&type=&date_from=&date_to= */
    public function movements(Request $request): AnonymousResourceCollection
    {
        $movements = StockMovement::with('ingredient', 'user')
            ->when($request->ingredient_id, fn ($q, $id) => $q->where('ingredient_id', $id))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->date_from, fn ($q, $d) => $q->where('created_at', '>=', $d.' 00:00:00'))
            ->when($request->date_to, fn ($q, $d) => $q->where('created_at', '<=', $d.' 23:59:59'))
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 20));

        return StockMovementResource::collection($movements);
    }

    /**
     * POST /ingredients/{id}/adjust
     * { "quantity": -50, "note": "Spilled milk" }  or  { "quantity": 1000, "unit_cost": 0.02, "note": "Found extra" }
     */
    public function adjust(Request $request, Ingredient $ingredient): JsonResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'not_in:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'note' => ['required', 'string', 'max:255'],
        ]);

        $movement = DB::transaction(function () use ($data, $ingredient, $request) {
            $before = (float) $ingredient->current_stock;
            $movement = $this->inventory->adjust($ingredient, (float) $data['quantity'],
                isset($data['unit_cost']) ? (float) $data['unit_cost'] : null, $data['note'], $request->user()->id);
            AuditLogger::log('stock_adjusted', $ingredient, ['current_stock' => $before],
                ['current_stock' => (float) $movement->balance_after, 'note' => $data['note']]);

            return $movement;
        });

        return response()->json([
            'movement' => new StockMovementResource($movement->load('ingredient', 'user')),
            'ingredient' => new IngredientResource($ingredient->fresh()),
        ], 201);
    }
}
