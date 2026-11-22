<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Product;
use App\Models\SaleDetail;
use Illuminate\Support\Collection;

/**
 * Checks the options chosen for a product at checkout and works out their
 * price and the label printed on the receipt ("Sugar 50%, Less ice, Large").
 */
class ModifierService
{
    /**
     * @param  int[]  $optionIds  options the cashier picked for this line
     * @return array{options: Collection<int, ModifierOption>, adjustment: float, summary: ?string}
     */
    public function resolve(Product $product, array $optionIds): array
    {
        $groups = $product->modifierGroups()->where('is_active', true)
            ->with(['options' => fn ($q) => $q->where('is_active', true)])
            ->get();

        $optionIds = array_values(array_unique(array_map('intval', $optionIds)));
        $allowed = $groups->flatMap->options->keyBy('id');

        foreach ($optionIds as $id) {
            if (! $allowed->has($id)) {
                throw new BusinessRuleException("An option chosen for {$product->name} is not available for this product.",
                    ['options' => ['Invalid option for '.$product->name.'.']]);
            }
        }

        $chosen = collect();
        foreach ($groups as $group) {
            $picked = $group->options->whereIn('id', $optionIds)->values();

            if ($group->selection_type === ModifierGroup::SINGLE && $picked->count() > 1) {
                throw new BusinessRuleException("Choose only one {$group->name} for {$product->name}.");
            }

            // Nothing picked → use the group's default (e.g. Sugar 100%, Normal ice, Medium).
            if ($picked->isEmpty()) {
                $default = $group->options->firstWhere('is_default', true);
                if ($default) {
                    $picked = collect([$default]);
                } elseif ($group->is_required) {
                    throw new BusinessRuleException("Please choose {$group->name} for {$product->name}.");
                }
            }

            foreach ($picked as $option) {
                $option->setRelation('group', $group);
                $chosen->push($option);
            }
        }

        return [
            'options' => $chosen,
            'adjustment' => round((float) $chosen->sum(fn ($o) => (float) $o->price_adjustment), 2),
            'summary' => $this->summary($chosen),
        ];
    }

    /** Save the chosen options on the sale line, copying everything that matters. */
    public function attach(SaleDetail $detail, Collection $options): void
    {
        foreach ($options as $option) {
            $detail->modifiers()->create([
                'modifier_option_id' => $option->id,
                'group_name' => $option->group->name,
                'option_name' => $option->name,
                'price_adjustment' => $option->price_adjustment,
                'scale_ingredient_id' => $option->group->scale_ingredient_id,
                'ingredient_multiplier' => $option->ingredient_multiplier,
                'recipe_multiplier' => $option->recipe_multiplier,
                'extra_ingredient_id' => $option->extra_ingredient_id,
                'extra_quantity' => $option->extra_quantity,
            ]);
        }
    }

    /**
     * Short receipt text. Options that start with a number get the group's
     * first word in front ("50%" in "Sugar level" → "Sugar 50%").
     */
    private function summary(Collection $options): ?string
    {
        if ($options->isEmpty()) {
            return null;
        }

        return $options->map(function ($o) {
            return preg_match('/^\d/', $o->name) ? strtok($o->group->name, ' ').' '.$o->name : $o->name;
        })->implode(', ');
    }
}
