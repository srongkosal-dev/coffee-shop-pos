<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PURCHASE_DETAIL: one ingredient line on a purchase.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients');
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 4);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('ALTER TABLE purchase_details ADD CONSTRAINT ck_purchase_details_values CHECK (
                quantity > 0 AND unit_cost >= 0 AND line_total >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_details');
    }
};
