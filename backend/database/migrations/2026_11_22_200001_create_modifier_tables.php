<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Product options (modifiers), like a Cambodian coffee shop POS:
 *   Sugar level 0% / 25% / 50% / 75% / 100% / 125%
 *   Ice level   No ice / Less / Normal / Extra
 *   Size        Small / Medium / Large  (price add-on)
 *   Add-ons     Extra shot (+$0.50, +18 g beans)
 *
 * modifier_groups      – a question asked for a product ("Sugar level")
 * modifier_options     – its answers, each with an optional price and stock effect
 * product_modifier_group – which questions each product asks
 * sale_detail_modifiers  – the answers chosen on a sale line (copied, so history never changes)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modifier_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->enum('selection_type', ['single', 'multiple'])->default('single');
            $table->boolean('is_required')->default(false);
            // The ingredient whose recipe amount this group scales (Sugar level → Sugar).
            $table->foreignId('scale_ingredient_id')->nullable()->constrained('ingredients');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('modifier_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modifier_group_id')->constrained('modifier_groups')->cascadeOnDelete();
            $table->string('name', 100);
            $table->decimal('price_adjustment', 10, 2)->default(0);      // +0.50 for Large
            $table->decimal('ingredient_multiplier', 6, 3)->nullable();  // 0.5 = half the sugar
            $table->decimal('recipe_multiplier', 6, 3)->nullable();      // 1.3 = Large uses 30% more of everything
            $table->foreignId('extra_ingredient_id')->nullable()->constrained('ingredients');
            $table->decimal('extra_quantity', 12, 3)->nullable();        // Extra shot: +18 g beans
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['modifier_group_id', 'name']);
        });

        Schema::create('product_modifier_group', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('modifier_group_id')->constrained('modifier_groups')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['product_id', 'modifier_group_id']);
        });

        Schema::table('sale_details', function (Blueprint $table) {
            $table->decimal('base_price', 10, 2)->default(0);       // product price before options
            $table->string('options_summary', 255)->nullable();     // "Sugar 50%, Less ice, Large"
        });

        Schema::create('sale_detail_modifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_detail_id')->constrained('sale_details')->cascadeOnDelete();
            $table->foreignId('modifier_option_id')->constrained('modifier_options');
            $table->string('group_name', 100);
            $table->string('option_name', 100);
            $table->decimal('price_adjustment', 10, 2)->default(0);
            // Copies of the stock effect at the time of sale.
            $table->unsignedBigInteger('scale_ingredient_id')->nullable();
            $table->decimal('ingredient_multiplier', 6, 3)->nullable();
            $table->decimal('recipe_multiplier', 6, 3)->nullable();
            $table->unsignedBigInteger('extra_ingredient_id')->nullable();
            $table->decimal('extra_quantity', 12, 3)->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('ALTER TABLE modifier_options ADD CONSTRAINT ck_modifier_options_values CHECK (
                (ingredient_multiplier IS NULL OR ingredient_multiplier >= 0)
                AND (recipe_multiplier IS NULL OR recipe_multiplier > 0)
                AND (extra_quantity IS NULL OR extra_quantity > 0))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_detail_modifiers');
        Schema::table('sale_details', fn (Blueprint $table) => $table->dropColumn(['base_price', 'options_summary']));
        Schema::dropIfExists('product_modifier_group');
        Schema::dropIfExists('modifier_options');
        Schema::dropIfExists('modifier_groups');
    }
};
