<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * INGREDIENT: stock items (coffee beans, milk, cups...). Each ingredient uses
 * one unit; recipes and purchases are written in that same unit.
 * average_cost is the weighted average cost of ONE unit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->enum('unit', ['g', 'kg', 'ml', 'l', 'pcs']);
            $table->decimal('current_stock', 14, 3)->default(0);
            $table->decimal('minimum_stock', 14, 3)->default(0);
            $table->decimal('average_cost', 14, 4)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('ALTER TABLE ingredients ADD CONSTRAINT ck_ingredients_stock CHECK (current_stock >= 0 AND minimum_stock >= 0 AND average_cost >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};
