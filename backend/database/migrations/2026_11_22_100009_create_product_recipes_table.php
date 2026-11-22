<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PRODUCT_RECIPE: how much of each ingredient ONE unit of a product uses.
 * This is the many-to-many link between products and ingredients.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients');
            $table->decimal('quantity', 12, 3);
            $table->timestamps();

            $table->unique(['product_id', 'ingredient_id']);
        });

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('ALTER TABLE product_recipes ADD CONSTRAINT ck_product_recipes_qty CHECK (quantity > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_recipes');
    }
};
