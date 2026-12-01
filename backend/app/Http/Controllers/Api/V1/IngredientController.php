<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\IngredientRequest;
use App\Http\Resources\IngredientResource;
use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use App\Services\ProductImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class IngredientController extends Controller
{
    private const IMAGE_FOLDER = 'uploads/ingredients';

    public function __construct(private InventoryService $inventory, private ProductImageService $images)
    {
    }

    /** GET /ingredients?search=&low_stock=1&per_page=all */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Ingredient::withCount('products')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%$s%"))
            ->when($request->boolean('low_stock'), fn ($q) => $q->lowStock())
            ->when($request->boolean('active'), fn ($q) => $q->where('is_active', true))
            ->orderBy('name');

        return IngredientResource::collection(
            $request->per_page === 'all' ? $query->get() : $query->paginate($request->integer('per_page', 15))
        );
    }

    public function store(IngredientRequest $request): JsonResponse
    {
        $ingredient = DB::transaction(function () use ($request) {
            $data = $request->safe()->only('name', 'unit', 'minimum_stock', 'is_active');
            if ($request->hasFile('image')) {
                $data['image_path'] = $this->images->store($request->file('image'), self::IMAGE_FOLDER);
            }
            $ingredient = Ingredient::create($data);

            $stock = (float) $request->input('opening_stock', 0);
            if ($stock > 0) {
                $this->inventory->receive($ingredient, $stock, (float) $request->input('opening_cost', 0),
                    StockMovement::OPENING, null, null, 'Opening stock', $request->user()->id);
            }
            AuditLogger::log('created', $ingredient, null, $ingredient->toArray());

            return $ingredient;
        });

        return (new IngredientResource($ingredient->fresh()))->response()->setStatusCode(201);
    }

    public function show(Ingredient $ingredient): IngredientResource
    {
        return new IngredientResource($ingredient->loadCount('products'));
    }

    public function update(IngredientRequest $request, Ingredient $ingredient): IngredientResource
    {
        $data = $request->safe()->except(['image', 'remove_image']);
        if ($request->hasFile('image')) {
            $this->images->delete($ingredient->image_path);
            $data['image_path'] = $this->images->store($request->file('image'), self::IMAGE_FOLDER);
        } elseif ($request->boolean('remove_image')) {
            $this->images->delete($ingredient->image_path);
            $data['image_path'] = null;
        }
        $ingredient->update($data);
        AuditLogger::changes('updated', $ingredient);

        return new IngredientResource($ingredient);
    }

    public function destroy(Ingredient $ingredient): JsonResponse
    {
        if ($ingredient->products()->exists() || $ingredient->stockMovements()->where('type', '!=', StockMovement::OPENING)->exists()) {
            return response()->json(['message' => 'This ingredient is used in recipes or has stock history. Mark it inactive instead.'], 422);
        }

        DB::transaction(function () use ($ingredient) {
            AuditLogger::log('deleted', $ingredient, $ingredient->toArray());
            $ingredient->stockMovements()->delete();
            $ingredient->delete();
        });

        return response()->json(null, 204);
    }
}
