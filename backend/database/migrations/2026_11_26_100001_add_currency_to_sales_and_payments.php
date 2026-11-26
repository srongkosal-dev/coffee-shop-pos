<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Riel (KHR) + dollar (USD) payments, like most shops in Cambodia.
 * Prices and reports stay in USD. Each sale keeps the exchange rate used
 * that day, and a payment made in riel keeps the riel amounts too.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('exchange_rate', 10, 2)->nullable();   // riel per 1 USD when the sale was made
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('currency', 3)->default('USD');          // USD or KHR (what the customer paid in)
            $table->decimal('exchange_rate', 10, 2)->nullable();
            $table->decimal('amount_khr', 14, 0)->nullable();       // riel applied to the bill
            $table->decimal('received_khr', 14, 0)->nullable();     // riel handed over
            $table->decimal('change_khr', 14, 0)->nullable();       // riel given back
        });

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement("ALTER TABLE payments ADD CONSTRAINT ck_payments_currency CHECK (currency IN ('USD', 'KHR'))");
            DB::statement('ALTER TABLE payments ADD CONSTRAINT ck_payments_khr CHECK (
                (amount_khr IS NULL OR amount_khr > 0) AND (received_khr IS NULL OR received_khr >= amount_khr)
                AND (change_khr IS NULL OR change_khr >= 0))');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('ALTER TABLE payments DROP CONSTRAINT ck_payments_currency');
            DB::statement('ALTER TABLE payments DROP CONSTRAINT ck_payments_khr');
        }
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['currency', 'exchange_rate', 'amount_khr', 'received_khr', 'change_khr']));
        Schema::table('sales', fn (Blueprint $table) => $table->dropColumn('exchange_rate'));
    }
};
