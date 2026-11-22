<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A question the cashier asks for a product, e.g. "Sugar level".
 * single   = pick one answer (sugar, ice, size)
 * multiple = pick any number (add-ons such as Extra shot)
 */
class ModifierGroup extends Model
{
    public const SINGLE = 'single';
    public const MULTIPLE = 'multiple';

    protected $attributes = ['selection_type' => 'single', 'is_required' => false, 'sort_order' => 0, 'is_active' => true];

    protected $fillable = ['name', 'selection_type', 'is_required', 'scale_ingredient_id', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function options(): HasMany
    {
        return $this->hasMany(ModifierOption::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scaleIngredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class, 'scale_ingredient_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_modifier_group')->withTimestamps();
    }
}
