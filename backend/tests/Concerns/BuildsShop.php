<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Ingredient;
use App\Models\PaymentMethod;
use App\Models\Product;

/**
 * Small, predictable shop used by the sales / inventory / report tests:
 *   Cappuccino $2.75 = 18 g Coffee Beans + 150 ml Fresh Milk
 *   Coffee Beans cost $0.02 per g, Fresh Milk $0.0015 per ml
 *   → cost of one Cappuccino = 0.36 + 0.225 = $0.585
 */
trait BuildsShop
{
    protected Product $cappuccino;
    protected Product $cake;            // no recipe → cost 0
    protected Ingredient $beans;
    protected Ingredient $milk;
    protected DiningTable $table;

    protected function buildShop(float $beansStock = 1000, float $milkStock = 5000): void
    {
        $category = Category::create(['name' => 'Hot Coffee']);
        $this->cappuccino = Product::create(['category_id' => $category->id, 'name' => 'Cappuccino', 'price' => 2.75]);
        $this->cake = Product::create(['category_id' => $category->id, 'name' => 'Chocolate Cake', 'price' => 2.50]);

        $this->beans = Ingredient::create(['name' => 'Coffee Beans', 'unit' => 'g', 'current_stock' => $beansStock, 'minimum_stock' => 100, 'average_cost' => 0.02]);
        $this->milk = Ingredient::create(['name' => 'Fresh Milk', 'unit' => 'ml', 'current_stock' => $milkStock, 'minimum_stock' => 500, 'average_cost' => 0.0015]);

        $this->cappuccino->ingredients()->attach([
            $this->beans->id => ['quantity' => 18],
            $this->milk->id => ['quantity' => 150],
        ]);

        $this->table = DiningTable::create(['table_number' => 'T1', 'capacity' => 4]);
    }

    protected function methodId(string $code): int
    {
        return PaymentMethod::where('code', $code)->value('id');
    }

    /** Checkout payload for N cappuccinos (takeaway by default). */
    protected function cappuccinoOrder(int $qty = 2, array $extra = []): array
    {
        return array_merge([
            'order_type' => 'takeaway',
            'items' => [['product_id' => $this->cappuccino->id, 'quantity' => $qty]],
        ], $extra);
    }

    protected function cash(float $amount, ?float $received = null): array
    {
        return ['payment_method_id' => $this->methodId('cash'), 'amount' => $amount, 'amount_received' => $received ?? $amount];
    }
}
