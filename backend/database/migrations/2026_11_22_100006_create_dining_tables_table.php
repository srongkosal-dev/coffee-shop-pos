<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DINING_TABLE: tables inside the shop. Dine-in orders must use one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dining_tables', function (Blueprint $table) {
            $table->id();
            $table->string('table_number', 20)->unique();
            $table->unsignedSmallInteger('capacity');
            $table->enum('status', ['available', 'occupied'])->default('available');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('ALTER TABLE dining_tables ADD CONSTRAINT ck_dining_tables_capacity CHECK (capacity > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dining_tables');
    }
};
