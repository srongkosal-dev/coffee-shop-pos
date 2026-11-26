<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Data the system always needs (roles, payment methods, expense categories,
 * default settings). Safe to run many times.
 */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [Role::ADMIN, 'Administrator', 'Full access, including users and settings'],
            [Role::MANAGER, 'Manager', 'Manages products, stock, purchases, expenses and reports'],
            [Role::CASHIER, 'Cashier', 'Uses the POS and takes payments'],
        ];
        foreach ($roles as [$name, $display, $description]) {
            Role::updateOrCreate(['name' => $name], ['display_name' => $display, 'description' => $description]);
        }

        foreach ([[PaymentMethod::CASH, 'Cash'], [PaymentMethod::QR, 'QR Payment'], [PaymentMethod::CARD, 'Card']] as [$code, $name]) {
            PaymentMethod::updateOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }

        foreach (['Staff Salary', 'Electricity', 'Rent', 'Internet and Other'] as $name) {
            ExpenseCategory::firstOrCreate(['name' => $name]);
        }

        $defaults = [
            'shop_name' => 'Coffee Shop',
            'shop_address' => '',
            'shop_phone' => '',
            'currency_symbol' => '$',
            'receipt_footer' => 'Thank you! See you again.',
            'exchange_rate' => '4100',   // riel per 1 USD
            'khr_rounding' => '100',     // round riel to the nearest 100
        ];
        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
