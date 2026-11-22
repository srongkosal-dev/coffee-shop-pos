<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ModifierGroupRequest;
use App\Http\Resources\ModifierGroupResource;
use App\Models\ModifierGroup;
use App\Models\SaleDetailModifier;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * Product options admin: Sugar level, Ice level, Size, Add-ons...
 * A group and its options are saved together in one request.
 */
class ModifierGroupController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ModifierGroupResource::collection(
            ModifierGroup::with('options', 'products:id', 'scaleIngredient')->orderBy('sort_order')->orderBy('name')->get()
        );
    }

    public function store(ModifierGroupRequest $request): JsonResponse
    {
        $group = DB::transaction(function () use ($request) {
            $group = ModifierGroup::create($this->groupData($request));
            $this->saveOptions($group, $request->validated('options'));
            $group->products()->sync($request->validated('product_ids') ?? []);
            AuditLogger::log('created', $group, null, $request->validated());

            return $group;
        });

        return (new ModifierGroupResource($this->load($group)))->response()->setStatusCode(201);
    }

    public function show(ModifierGroup $modifierGroup): ModifierGroupResource
    {
        return new ModifierGroupResource($this->load($modifierGroup));
    }

    public function update(ModifierGroupRequest $request, ModifierGroup $modifierGroup): ModifierGroupResource
    {
        DB::transaction(function () use ($request, $modifierGroup) {
            $old = $this->load($modifierGroup)->toArray();
            $modifierGroup->update($this->groupData($request));
            $this->saveOptions($modifierGroup, $request->validated('options'));
            if ($request->has('product_ids')) {
                $modifierGroup->products()->sync($request->validated('product_ids') ?? []);
            }
            AuditLogger::log('updated', $modifierGroup, $old, $request->validated());
        });

        return new ModifierGroupResource($this->load($modifierGroup));
    }

    /** Groups already used on sales are deactivated instead of deleted. */
    public function destroy(ModifierGroup $modifierGroup): JsonResponse
    {
        $used = SaleDetailModifier::whereIn('modifier_option_id', $modifierGroup->options()->pluck('id'))->exists();
        if ($used) {
            $modifierGroup->update(['is_active' => false]);
            AuditLogger::log('deactivated', $modifierGroup);

            return response()->json(['message' => 'This option group was used on sales, so it was deactivated instead of deleted.']);
        }

        AuditLogger::log('deleted', $modifierGroup, $modifierGroup->toArray());
        $modifierGroup->delete();

        return response()->json(null, 204);
    }

    private function groupData(ModifierGroupRequest $request): array
    {
        $data = $request->safe()->only('name', 'selection_type', 'is_required', 'scale_ingredient_id', 'is_active');
        $data['sort_order'] = (int) ($request->validated('sort_order') ?? 0);

        return $data;
    }

    /**
     * Update options sent with an id, create the new ones, and remove the
     * ones no longer listed (deactivated if a sale already used them).
     */
    private function saveOptions(ModifierGroup $group, array $options): void
    {
        $keep = [];
        foreach (array_values($options) as $i => $data) {
            $values = [
                'name' => $data['name'],
                'price_adjustment' => $data['price_adjustment'] ?? 0,
                'ingredient_multiplier' => $data['ingredient_multiplier'] ?? null,
                'recipe_multiplier' => $data['recipe_multiplier'] ?? null,
                'extra_ingredient_id' => $data['extra_ingredient_id'] ?? null,
                'extra_quantity' => $data['extra_quantity'] ?? null,
                'is_default' => (bool) ($data['is_default'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort_order' => $i,
            ];
            // Match by id, or by name (re-adding a removed option brings it back).
            $option = ! empty($data['id'])
                ? $group->options()->whereKey($data['id'])->first()
                : $group->options()->where('name', $data['name'])->first();
            $option ? $option->update($values) : $option = $group->options()->create($values);
            $keep[] = $option->id;
        }

        foreach ($group->options()->whereNotIn('id', $keep)->get() as $removed) {
            SaleDetailModifier::where('modifier_option_id', $removed->id)->exists()
                ? $removed->update(['is_active' => false])
                : $removed->delete();
        }
    }

    private function load(ModifierGroup $group): ModifierGroup
    {
        return $group->fresh(['options', 'products:id', 'scaleIngredient']);
    }
}
