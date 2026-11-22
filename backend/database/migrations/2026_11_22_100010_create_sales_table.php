<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SALE: one customer order.
 * - dine_in orders must have a dining table, takeaway orders must not (CHECK).
 * - total_cost is the cost of goods sold, filled in when the sale is completed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 30)->unique();
            $table->foreignId('user_id')->constrained('users');               // cashier
            $table->enum('order_type', ['dine_in', 'takeaway']);
            $table->foreignId('dining_table_id')->nullable()->constrained('dining_tables');
            $table->enum('status', ['pending', 'preparing', 'ready', 'completed', 'cancelled'])->default('pending');
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('total_cost', 12, 4)->default(0);
            $table->string('notes', 500)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['status', 'completed_at']);
            $table->index('created_at');
        });

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement("ALTER TABLE sales ADD CONSTRAINT ck_sales_table_by_type CHECK (
                (order_type = 'dine_in' AND dining_table_id IS NOT NULL)
                OR (order_type = 'takeaway' AND dining_table_id IS NULL))");
            DB::statement('ALTER TABLE sales ADD CONSTRAINT ck_sales_amounts CHECK (
                subtotal >= 0 AND discount_amount >= 0 AND discount_amount <= subtotal
                AND total_amount = subtotal - discount_amount AND total_cost >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
