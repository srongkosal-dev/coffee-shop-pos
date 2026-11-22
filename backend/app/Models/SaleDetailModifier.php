<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An option chosen on a sale line. Names, price and stock effect are COPIED
 * here at checkout, so editing an option later never changes old sales.
 */
class SaleDetailModifier extends Model
{
    protected $fillable = [
        'sale_detail_id', 'modifier_option_id', 'group_name', 'option_name', 'price_adjustment',
        'scale_ingredient_id', 'ingredient_multiplier', 'recipe_multiplier', 'extra_ingredient_id', 'extra_quantity',
    ];

    protected function casts(): array
    {
        return [
            'price_adjustment' => 'decimal:2',
            'ingredient_multiplier' => 'decimal:3',
            'recipe_multiplier' => 'decimal:3',
            'extra_quantity' => 'decimal:3',
        ];
    }

    public function saleDetail(): BelongsTo
    {
        return $this->belongsTo(SaleDetail::class);
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(ModifierOption::class, 'modifier_option_id');
    }
}
