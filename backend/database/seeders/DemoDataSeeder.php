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
        $this->seedModifiers();
        $this->seedSuppliers();
        $this->seedExpenses();
    }

    protected function seedStaff(): void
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

    protected function seedMenu(): void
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

    protected function seedTables(): void
    {
        foreach ([['T1', 2], ['T2', 2], ['T3', 4], ['T4', 4], ['T5', 4], ['T6', 6]] as [$number, $capacity]) {
            DiningTable::firstOrCreate(['table_number' => $number], ['capacity' => $capacity]);
        }
    }

    protected function seedInventory(): void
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
            'Americano' => ['Coffee Beans' => 18, 'Water' => 200, 'Sugar' => 10, 'Paper Cups' => 1],
            'Cappuccino' => ['Coffee Beans' => 18, 'Fresh Milk' => 150, 'Sugar' => 10, 'Paper Cups' => 1],
            'Latte' => ['Coffee Beans' => 18, 'Fresh Milk' => 200, 'Sugar' => 10, 'Paper Cups' => 1],
            'Mocha' => ['Coffee Beans' => 18, 'Fresh Milk' => 150, 'Chocolate Syrup' => 30, 'Sugar' => 5, 'Paper Cups' => 1],
            'Iced Americano' => ['Coffee Beans' => 18, 'Ice' => 100, 'Water' => 150, 'Sugar' => 15, 'Plastic Cups' => 1],
            'Iced Latte' => ['Coffee Beans' => 18, 'Fresh Milk' => 180, 'Ice' => 100, 'Sugar' => 15, 'Plastic Cups' => 1],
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

    /**
     * Options asked at the counter, like most coffee shops in Cambodia:
     * sugar level, ice level, cup size and add-ons.
     */
    protected function seedModifiers(): void
    {
        $ing = Ingredient::pluck('id', 'name');

        $groups = [
            // name => [type, required, scales ingredient, sort, options[name, price, ingredient ×, recipe ×, extra ingredient, extra qty, default]]
            'Sugar level' => ['single', false, 'Sugar', 1, [
                ['0%', 0, 0], ['25%', 0, 0.25], ['50%', 0, 0.5], ['75%', 0, 0.75],
                ['100%', 0, 1, null, null, null, true], ['125%', 0, 1.25],
            ]],
            'Ice level' => ['single', false, 'Ice', 2, [
                ['No ice', 0, 0], ['Less ice', 0, 0.5], ['Normal ice', 0, 1, null, null, null, true], ['Extra ice', 0, 1.5],
            ]],
            'Size' => ['single', true, null, 3, [
                ['Small', -0.25, null, 0.8], ['Medium', 0, null, 1, null, null, true], ['Large', 0.5, null, 1.3],
            ]],
            'Add-ons' => ['multiple', false, null, 4, [
                ['Extra shot', 0.5, null, null, 'Coffee Beans', 18],
            ]],
        ];

        $created = [];
        foreach ($groups as $name => [$type, $required, $scale, $sort, $options]) {
            $group = \App\Models\ModifierGroup::firstOrCreate(['name' => $name], [
                'selection_type' => $type, 'is_required' => $required,
                'scale_ingredient_id' => $scale ? $ing[$scale] : null, 'sort_order' => $sort,
            ]);
            foreach ($options as $i => $o) {
                $group->options()->firstOrCreate(['name' => $o[0]], [
                    'price_adjustment' => $o[1],
                    'ingredient_multiplier' => $o[2] ?? null,
                    'recipe_multiplier' => $o[3] ?? null,
                    'extra_ingredient_id' => isset($o[4]) ? $ing[$o[4]] : null,
                    'extra_quantity' => $o[5] ?? null,
                    'is_default' => $o[6] ?? false,
                    'sort_order' => $i,
                ]);
            }
            $created[$name] = $group->id;
        }

        // Which questions each drink asks.
        $links = [
            'Americano' => ['Sugar level', 'Size', 'Add-ons'],
            'Cappuccino' => ['Sugar level', 'Size', 'Add-ons'],
            'Latte' => ['Sugar level', 'Size', 'Add-ons'],
            'Mocha' => ['Sugar level', 'Size', 'Add-ons'],
            'Iced Americano' => ['Sugar level', 'Ice level', 'Size', 'Add-ons'],
            'Iced Latte' => ['Sugar level', 'Ice level', 'Size', 'Add-ons'],
            'Matcha Latte' => ['Sugar level', 'Ice level', 'Size'],
            'Chocolate Smoothie' => ['Sugar level', 'Ice level', 'Size'],
        ];
        foreach ($links as $productName => $names) {
            Product::where('name', $productName)->first()?->modifierGroups()
                ->syncWithoutDetaching(collect($names)->map(fn ($n) => $created[$n])->all());
        }
    }

    protected function seedSuppliers(): void
    {
        Supplier::firstOrCreate(['name' => 'Mondulkiri Coffee Roasters'], ['contact_person' => 'Mr. Rith', 'phone' => '010 111 222']);
        Supplier::firstOrCreate(['name' => 'Fresh Dairy Co.'], ['contact_person' => 'Ms. Sreymom', 'phone' => '011 333 444']);
        Supplier::firstOrCreate(['name' => 'Cafe Supplies Wholesale'], ['contact_person' => 'Mr. Bora', 'phone' => '012 555 666']);
    }

    protected function seedExpenses(): void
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
