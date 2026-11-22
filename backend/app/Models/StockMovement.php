<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const PURCHASE = 'purchase';
    public const SALE = 'sale';
    public const SALE_REVERSAL = 'sale_reversal';
    public const ADJUSTMENT = 'adjustment';
    public const OPENING = 'opening';

    protected $fillable = [
        'ingredient_id', 'type', 'quantity', 'unit_cost', 'balance_after',
        'reference_type', 'reference_id', 'note', 'user_id',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'unit_cost' => 'decimal:4', 'balance_after' => 'decimal:3'];
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
