<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleDetail extends Model
{
    protected $fillable = [
        'sale_id', 'product_id', 'product_name', 'quantity', 'base_price', 'unit_price', 'line_total',
        'unit_cost', 'line_cost', 'options_summary',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'base_price' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'unit_cost' => 'decimal:4',
            'line_cost' => 'decimal:4',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Options chosen for this line (sugar, ice, size, add-ons). */
    public function modifiers(): HasMany
    {
        return $this->hasMany(SaleDetailModifier::class);
    }

    public function ingredientUsages(): HasMany
    {
        return $this->hasMany(SaleIngredientUsage::class);
    }
}
