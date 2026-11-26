<?php

namespace Database\Seeders;

/**
 * For a NEW SHOP: a starter menu, tables, ingredients with recipes, drink
 * options and suppliers, but NO demo staff accounts and NO demo expenses.
 * The shop edits prices and stock afterwards.
 *   php artisan db:seed --class=StarterMenuSeeder
 */
class StarterMenuSeeder extends DemoDataSeeder
{
    public function run(): void
    {
        $this->seedMenu();
        $this->seedTables();
        $this->seedInventory();
        $this->seedModifiers();
        $this->seedSuppliers();
    }
}
