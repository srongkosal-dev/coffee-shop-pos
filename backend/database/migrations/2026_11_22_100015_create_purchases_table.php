<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PURCHASE: an order of ingredients from a supplier.
 * Stock only increases when status becomes "received".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_number', 30)->unique();
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->foreignId('user_id')->constrained('users');
            $table->date('purchase_date');
            $table->enum('status', ['ordered', 'received', 'cancelled'])->default('ordered');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->timestamp('received_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users');
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['status', 'purchase_date']);
        });

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('ALTER TABLE purchases ADD CONSTRAINT ck_purchases_total CHECK (total_amount >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
