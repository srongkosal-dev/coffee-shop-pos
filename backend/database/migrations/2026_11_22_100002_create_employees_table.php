<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * EMPLOYEE: the people who work in the shop (with or without a login account).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_code', 20)->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('gender', 10)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('position', 100);               // Barista, Cashier, Manager...
            $table->decimal('salary', 12, 2)->default(0);  // monthly salary
            $table->date('hire_date');
            $table->enum('status', ['active', 'on_leave', 'terminated'])->default('active');
            $table->timestamps();

            $table->index(['last_name', 'first_name']);
        });

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('ALTER TABLE employees ADD CONSTRAINT ck_employees_salary CHECK (salary >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
