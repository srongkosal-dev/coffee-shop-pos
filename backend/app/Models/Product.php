<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    /** Default values for new records (same as the database defaults). */
    protected $attributes = ['is_available' => true];

    protected $fillable = ['category_id', 'name', 'description', 'price', 'image_path', 'is_available'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_available' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Recipe lines (product_recipes rows). */
    public function recipes(): HasMany
    {
        return $this->hasMany(ProductRecipe::class);
    }

    /** Ingredients through the recipe table, with the quantity per product. */
    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'product_recipes')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    /** Option groups this product asks for (sugar, ice, size, add-ons). */
    public function modifierGroups(): BelongsToMany
    {
        return $this->belongsToMany(ModifierGroup::class, 'product_modifier_group')
            ->withTimestamps()
            ->orderBy('modifier_groups.sort_order')
            ->orderBy('modifier_groups.id');
    }

    public function saleDetails(): HasMany
    {
        return $this->hasMany(SaleDetail::class);
    }

    /** Public URL of the image, or null. */
    public function getImageUrlAttribute(): ?string
    {
        // A site-relative URL works on any address (localhost or a public tunnel).
        return $this->image_path ? '/'.ltrim($this->image_path, '/') : null;
    }
}
