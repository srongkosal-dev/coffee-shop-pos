<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One answer to a modifier group, e.g. "50%" for Sugar level.
 *
 * price_adjustment       added to the product price (+0.50 for Large, 0 for sugar)
 * ingredient_multiplier  scales the group's ingredient in the recipe (sugar 50% → 0.5)
 * recipe_multiplier      scales the whole recipe (Large → 1.3)
 * extra_ingredient_id + extra_quantity  adds stock use (Extra shot → +18 g beans)
 */
class ModifierOption extends Model
{
    protected $attributes = ['price_adjustment' => 0, 'is_default' => false, 'sort_order' => 0, 'is_active' => true];

    protected $fillable = [
        'modifier_group_id', 'name', 'price_adjustment', 'ingredient_multiplier', 'recipe_multiplier',
        'extra_ingredient_id', 'extra_quantity', 'is_default', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_adjustment' => 'decimal:2',
            'ingredient_multiplier' => 'decimal:3',
            'recipe_multiplier' => 'decimal:3',
            'extra_quantity' => 'decimal:3',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ModifierGroup::class, 'modifier_group_id');
    }

    public function extraIngredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class, 'extra_ingredient_id');
    }
}
