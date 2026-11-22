<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

/** The recipe of one product: which ingredients and how much of each. */
class RecipeController extends Controller
{
    /** GET /products/{id}/recipe */
    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load('category', 'ingredients'));
    }

    /**
     * PUT /products/{id}/recipe
     * { "ingredients": [ { "ingredient_id": 1, "quantity": 18 }, ... ] }
     * Replaces the whole recipe. An empty list removes the recipe.
     */
    public function update(Request $request, Product $product): ProductResource
    {
        $data = $request->validate([
            'ingredients' => ['present', 'array'],
            'ingredients.*.ingredient_id' => ['required', 'integer', 'distinct', 'exists:ingredients,id'],
            'ingredients.*.quantity' => ['required', 'numeric', 'gt:0', 'max:1000000'],
        ]);

        $old = $product->ingredients()->pluck('product_recipes.quantity', 'ingredients.name')->toArray();

        $sync = collect($data['ingredients'])
            ->mapWithKeys(fn ($line) => [$line['ingredient_id'] => ['quantity' => $line['quantity']]])
            ->all();
        $product->ingredients()->sync($sync);

        $new = $product->ingredients()->pluck('product_recipes.quantity', 'ingredients.name')->toArray();
        AuditLogger::log('recipe_updated', $product, $old, $new);

        return new ProductResource($product->load('category', 'ingredients'));
    }
}
