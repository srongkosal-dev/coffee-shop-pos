<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * EXPENSE: an operating cost, recorded ONCE on its accounting date.
 * A monthly bill is one row in that month; it is never split or repeated daily.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_category_id')->constrained('expense_categories');
            $table->foreignId('user_id')->constrained('users');
            $table->decimal('amount', 12, 2);
            $table->date('expense_date');
            $table->string('description', 500)->nullable();
            $table->string('reference', 100)->nullable();   // bill / receipt number
            $table->timestamps();

            $table->index('expense_date');
            $table->index(['expense_category_id', 'expense_date']);
        });

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('ALTER TABLE expenses ADD CONSTRAINT ck_expenses_amount CHECK (amount > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
