<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    public function test_sql_server_migrations_create_all_tables(): void
    {
        $this->assertSame('sqlsrv', DB::getDriverName());

        foreach ([
            'roles', 'employees', 'users', 'categories', 'products', 'dining_tables', 'sales',
            'sale_details', 'payments', 'payment_methods', 'ingredients', 'product_recipes',
            'stock_movements', 'sale_ingredient_usages', 'suppliers', 'purchases', 'purchase_details',
            'expense_categories', 'expenses', 'audit_logs', 'settings', 'personal_access_tokens',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table $table");
        }
    }

    public function test_demo_seeder_builds_products_with_recipes(): void
    {
        $this->seed(DemoDataSeeder::class);

        $cappuccino = Product::where('name', 'Cappuccino')->with('ingredients')->firstOrFail();
        $quantities = $cappuccino->ingredients->pluck('pivot.quantity', 'name');

        $this->assertEquals(18, (float) $quantities['Coffee Beans']);
        $this->assertEquals(150, (float) $quantities['Fresh Milk']);
        $this->assertSame('Hot Coffee', $cappuccino->category->name);
    }

    public function test_check_constraint_blocks_takeaway_sale_with_a_table(): void
    {
        $user = User::factory()->create();
        $table = DiningTable::create(['table_number' => 'X1', 'capacity' => 2]);

        $this->expectException(QueryException::class);

        DB::table('sales')->insert([
            'invoice_number' => 'TEST-1', 'user_id' => $user->id, 'order_type' => 'takeaway',
            'dining_table_id' => $table->id, 'status' => 'pending', 'payment_status' => 'unpaid',
            'subtotal' => 2, 'discount_amount' => 0, 'total_amount' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_check_constraint_blocks_negative_stock(): void
    {
        $this->expectException(QueryException::class);

        Ingredient::create(['name' => 'Bad', 'unit' => 'g', 'current_stock' => -1]);
    }

    public function test_product_names_are_unique(): void
    {
        $category = Category::create(['name' => 'Tea']);
        Product::create(['category_id' => $category->id, 'name' => 'Green Tea', 'price' => 1]);

        $this->expectException(QueryException::class);
        Product::create(['category_id' => $category->id, 'name' => 'Green Tea', 'price' => 2]);
    }
}
