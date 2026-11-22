<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Services\ProductImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function __construct(private ProductImageService $images)
    {
    }

    /**
     * GET /products?search=&category_id=&available=1&per_page=
     * per_page=all returns every match (used by the POS screen).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        // Active option groups + options come with each product, so the POS can
        // show the sugar / ice / size popup without another request.
        $query = Product::with(['category', 'modifierGroups' => fn ($q) => $q->where('is_active', true)
            ->with(['options' => fn ($o) => $o->where('is_active', true)])])
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%$s%"))
            ->when($request->category_id, fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->boolean('available'), fn ($q) => $q->where('is_available', true)
                ->whereHas('category', fn ($c) => $c->where('is_active', true)))
            ->orderBy('name');

        $products = $request->per_page === 'all'
            ? $query->get()
            : $query->paginate($request->integer('per_page', 15));

        return ProductResource::collection($products);
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $data = $request->safe()->except(['image', 'remove_image', 'modifier_group_ids']);
        if ($request->hasFile('image')) {
            $data['image_path'] = $this->images->store($request->file('image'));
        }

        $product = Product::create($data);
        $this->syncModifiers($request, $product);
        AuditLogger::log('created', $product, null, $product->toArray());

        return (new ProductResource($product->load('category', 'modifierGroups')))->response()->setStatusCode(201);
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load('category', 'ingredients', 'modifierGroups.options'));
    }

    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $data = $request->safe()->except(['image', 'remove_image', 'modifier_group_ids']);

        if ($request->hasFile('image')) {
            $this->images->delete($product->image_path);
            $data['image_path'] = $this->images->store($request->file('image'));
        } elseif ($request->boolean('remove_image')) {
            $this->images->delete($product->image_path);
            $data['image_path'] = null;
        }

        $product->update($data);
        $this->syncModifiers($request, $product);
        AuditLogger::changes('updated', $product);   // price changes are audited

        return new ProductResource($product->load('category', 'modifierGroups'));
    }

    /** Link the option groups when the form sent them (an empty value removes all). */
    private function syncModifiers(ProductRequest $request, Product $product): void
    {
        if ($request->has('modifier_group_ids')) {
            $product->modifierGroups()->sync($request->validated('modifier_group_ids') ?? []);
        }
    }

    /** Products that were sold keep their history: mark them unavailable instead. */
    public function destroy(Product $product): JsonResponse
    {
        if ($product->saleDetails()->exists()) {
            return response()->json(['message' => 'This product has sales history. Mark it unavailable instead of deleting it.'], 422);
        }

        AuditLogger::log('deleted', $product, $product->toArray());
        $this->images->delete($product->image_path);
        $product->delete();

        return response()->json(null, 204);
    }
}
