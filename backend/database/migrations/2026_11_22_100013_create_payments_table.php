<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PAYMENT: money received for a sale. A sale can have many payments
 * (split payments). amount is the part applied to the sale; for cash,
 * amount_received and change_amount record what the customer handed over.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods');
            $table->foreignId('user_id')->constrained('users');
            $table->decimal('amount', 12, 2);
            $table->decimal('amount_received', 12, 2)->nullable();
            $table->decimal('change_amount', 12, 2)->default(0);
            $table->enum('status', ['success', 'failed', 'void'])->default('success');
            $table->string('reference', 100)->nullable();   // QR / card transaction reference
            $table->timestamp('paid_at');
            $table->timestamps();

            $table->index(['sale_id', 'status']);
            $table->index('paid_at');
        });

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('ALTER TABLE payments ADD CONSTRAINT ck_payments_amounts CHECK (
                amount > 0 AND change_amount >= 0 AND (amount_received IS NULL OR amount_received >= amount))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
