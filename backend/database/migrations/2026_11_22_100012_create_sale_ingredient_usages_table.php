<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historical ingredient usage / cost snapshot.
 * When a sale is completed we record exactly how much of each ingredient was
 * used and what one unit cost at that moment. COGS is calculated from here,
 * so changing an ingredient's cost later never changes past profit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_ingredient_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_detail_id')->constrained('sale_details')->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients');
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 4);
            $table->decimal('total_cost', 14, 4);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_ingredient_usages');
    }
};
