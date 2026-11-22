<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Development sample data: staff, menu, tables, ingredients, recipes,
 * suppliers and this month's example expenses.
 *
 * DEVELOPMENT ONLY. All demo accounts use the password "password".
 * Change them (or deactivate them) before using the system for real.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedStaff();
        $this->seedMenu();
        $this->seedTables();
        $this->seedInventory();
        $this->seedSuppliers();
        $this->seedExpenses();
    }

    private function seedStaff(): void
    {
        $staff = [
            ['EMP-001', 'Sok', 'Dara', 'Owner / Admin', 800, Role::ADMIN, 'admin@coffeepos.test'],
            ['EMP-002', 'Chan', 'Sophea', 'Shop Manager', 500, Role::MANAGER, 'manager@coffeepos.test'],
            ['EMP-003', 'Lim', 'Vanna', 'Cashier / Barista', 300, Role::CASHIER, 'cashier@coffeepos.test'],
        ];

        foreach ($staff as [$code, $first, $last, $position, $salary, $role, $email]) {
            $employee = Employee::updateOrCreate(['employee_code' => $code], [
                'first_name' => $first, 'last_name' => $last, 'position' => $position,
                'salary' => $salary, 'hire_date' => now()->subMonths(6)->toDateString(),
                'status' => 'active', 'phone' => '012 345 678', 'email' => $email,
            ]);

            User::updateOrCreate(['email' => $email], [
                'name' => "$first $last",
                'password' => 'password',
                'role_id' => Role::where('name', $role)->value('id'),
                'employee_id' => $employee->id,
                'is_active' => true,
            ]);
        }
    }

    private function seedMenu(): void
    {
        $menu = [
            'Hot Coffee' => [['Americano', 2.00], ['Cappuccino', 2.75], ['Latte', 2.75], ['Mocha', 3.00]],
            'Iced Coffee' => [['Iced Americano', 2.25], ['Iced Latte', 3.00]],
            'Tea' => [['Matcha Latte', 3.25]],
            'Smoothies' => [['Chocolate Smoothie', 3.50]],
            'Bakery' => [['Chocolate Cake', 2.50]],
        ];

        $order = 1;
        foreach ($menu as $categoryName => $products) {
            $category = Category::firstOrCreate(['name' => $categoryName], ['sort_order' => $order++]);
            foreach ($products as [$name, $price]) {
                Product::firstOrCreate(['name' => $name], ['category_id' => $category->id, 'price' => $price]);
            }
        }
    }

    private function seedTables(): void
    {
        foreach ([['T1', 2], ['T2', 2], ['T3', 4], ['T4', 4], ['T5', 4], ['T6', 6]] as [$number, $capacity]) {
            DiningTable::firstOrCreate(['table_number' => $number], ['capacity' => $capacity]);
        }
    }

    private function seedInventory(): void
    {
        // name => [unit, opening stock, minimum stock, cost per unit]
        $ingredients = [
            'Coffee Beans' => ['g', 5000, 1000, 0.0200],      // $20 per kg
            'Fresh Milk' => ['ml', 20000, 4000, 0.0015],      // $1.50 per litre
            'Water' => ['ml', 100000, 10000, 0],
            'Sugar' => ['g', 3000, 500, 0.0010],
            'Ice' => ['g', 20000, 3000, 0.0002],
            'Chocolate Syrup' => ['ml', 3000, 500, 0.0080],
            'Matcha Powder' => ['g', 1000, 200, 0.0600],
            'Plastic Cups' => ['pcs', 500, 100, 0.0500],
            'Paper Cups' => ['pcs', 500, 100, 0.0400],
            'Chocolate Cake Slice' => ['pcs', 20, 5, 1.0000],
        ];

        foreach ($ingredients as $name => [$unit, $stock, $min, $cost]) {
            $ingredient = Ingredient::firstOrCreate(['name' => $name], [
                'unit' => $unit, 'current_stock' => $stock, 'minimum_stock' => $min, 'average_cost' => $cost,
            ]);

            if ($ingredient->wasRecentlyCreated) {
                StockMovement::create([
                    'ingredient_id' => $ingredient->id, 'type' => StockMovement::OPENING,
                    'quantity' => $stock, 'unit_cost' => $cost, 'balance_after' => $stock,
                    'note' => 'Opening stock (demo data)',
                ]);
            }
        }

        // product => [ingredient => quantity per product]
        $recipes = [
            'Americano' => ['Coffee Beans' => 18, 'Water' => 200, 'Paper Cups' => 1],
            'Cappuccino' => ['Coffee Beans' => 18, 'Fresh Milk' => 150, 'Paper Cups' => 1],
            'Latte' => ['Coffee Beans' => 18, 'Fresh Milk' => 200, 'Paper Cups' => 1],
            'Mocha' => ['Coffee Beans' => 18, 'Fresh Milk' => 150, 'Chocolate Syrup' => 30, 'Paper Cups' => 1],
            'Iced Americano' => ['Coffee Beans' => 18, 'Ice' => 100, 'Water' => 150, 'Plastic Cups' => 1],
            'Iced Latte' => ['Coffee Beans' => 18, 'Fresh Milk' => 180, 'Ice' => 100, 'Plastic Cups' => 1],
            'Matcha Latte' => ['Matcha Powder' => 5, 'Fresh Milk' => 200, 'Sugar' => 10, 'Plastic Cups' => 1],
            'Chocolate Smoothie' => ['Chocolate Syrup' => 40, 'Fresh Milk' => 150, 'Ice' => 150, 'Plastic Cups' => 1],
            'Chocolate Cake' => ['Chocolate Cake Slice' => 1],
        ];

        $ingredientIds = Ingredient::pluck('id', 'name');
        foreach ($recipes as $productName => $lines) {
            $product = Product::where('name', $productName)->first();
            if (! $product) {
                continue;
            }
            $sync = [];
            foreach ($lines as $ingredientName => $qty) {
                $sync[$ingredientIds[$ingredientName]] = ['quantity' => $qty];
            }
            $product->ingredients()->sync($sync);
        }
    }

    private function seedSuppliers(): void
    {
        Supplier::firstOrCreate(['name' => 'Mondulkiri Coffee Roasters'], ['contact_person' => 'Mr. Rith', 'phone' => '010 111 222']);
        Supplier::firstOrCreate(['name' => 'Fresh Dairy Co.'], ['contact_person' => 'Ms. Sreymom', 'phone' => '011 333 444']);
        Supplier::firstOrCreate(['name' => 'Cafe Supplies Wholesale'], ['contact_person' => 'Mr. Bora', 'phone' => '012 555 666']);
    }

    private function seedExpenses(): void
    {
        $adminId = User::where('email', 'admin@coffeepos.test')->value('id');
        $firstOfMonth = now()->startOfMonth()->toDateString();

        // The example monthly expenses from the spec, recorded ONCE this month.
        $examples = [
            'Staff Salary' => [15, 'Staff salary allocation'],
            'Electricity' => [3, 'Electricity bill'],
            'Rent' => [10, 'Rent allocation'],
            'Internet and Other' => [2, 'Internet and other costs'],
        ];

        foreach ($examples as $categoryName => [$amount, $description]) {
            $categoryId = ExpenseCategory::where('name', $categoryName)->value('id');
            Expense::firstOrCreate(
                ['expense_category_id' => $categoryId, 'expense_date' => $firstOfMonth, 'description' => $description],
                ['amount' => $amount, 'user_id' => $adminId],
            );
        }
    }
}
