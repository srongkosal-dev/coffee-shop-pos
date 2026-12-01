<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    use HasFactory;

    public const UNITS = ['g', 'kg', 'ml', 'l', 'pcs'];

    /** Default values for new records (same as the database defaults). */
    protected $attributes = ['current_stock' => 0, 'minimum_stock' => 0, 'average_cost' => 0, 'is_active' => true];

    protected $fillable = ['name', 'unit', 'image_path', 'current_stock', 'minimum_stock', 'average_cost', 'is_active'];

    /** Public URL of the photo, or null. */
    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? '/'.ltrim($this->image_path, '/') : null;
    }

    protected function casts(): array
    {
        return [
            'current_stock' => 'decimal:3',
            'minimum_stock' => 'decimal:3',
            'average_cost' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_recipes')->withPivot('quantity')->withTimestamps();
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLowStock(): bool
    {
        return (float) $this->current_stock <= (float) $this->minimum_stock;
    }

    /** Ingredients at or below their minimum stock. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('current_stock', '<=', 'minimum_stock');
    }
}
