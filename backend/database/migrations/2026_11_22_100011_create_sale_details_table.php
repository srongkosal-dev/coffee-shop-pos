<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SALE_DETAIL: one line of a sale. product_name and unit_price are copied from
 * the product when the sale is made, so later price changes never alter history.
 * unit_cost / line_cost are filled in from the ingredients actually consumed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->string('product_name', 150);
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('line_total', 12, 2);
            $table->decimal('unit_cost', 14, 4)->default(0);
            $table->decimal('line_cost', 14, 4)->default(0);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('ALTER TABLE sale_details ADD CONSTRAINT ck_sale_details_values CHECK (
                quantity > 0 AND unit_price >= 0 AND line_total = quantity * unit_price AND line_cost >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_details');
    }
};
