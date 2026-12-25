<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Database\Seeder;

class StoreOrderSeeder extends Seeder
{
    public function run(): void
    {
        $existingCustomers = Customer::count();
        if ($existingCustomers < 10) {
            Customer::factory()->count(10 - $existingCustomers)->create();
        }

        $products = [
            ['name' => 'Colgate Toothpaste', 'code' => 'PRD-001', 'price' => 50, 'tax_percentage' => 8, 'stock_quantity' => 100],
            ['name' => 'Parle-G Biscuit', 'code' => 'PRD-002', 'price' => 10, 'tax_percentage' => 8, 'stock_quantity' => 200],
            ['name' => 'Milk 1L', 'code' => 'PRD-003', 'price' => 30, 'tax_percentage' => 5, 'stock_quantity' => 8],
            ['name' => 'Bread', 'code' => 'PRD-004', 'price' => 40, 'tax_percentage' => 5, 'stock_quantity' => 4],
            ['name' => 'Eggs (12)', 'code' => 'PRD-005', 'price' => 60, 'tax_percentage' => 5, 'stock_quantity' => 2],
            ['name' => 'Rice 5kg', 'code' => 'PRD-006', 'price' => 250, 'tax_percentage' => 5, 'stock_quantity' => 150],
            ['name' => 'Sugar 1kg', 'code' => 'PRD-007', 'price' => 45, 'tax_percentage' => 5, 'stock_quantity' => 70],
            ['name' => 'Cooking Oil 1L', 'code' => 'PRD-008', 'price' => 150, 'tax_percentage' => 12, 'stock_quantity' => 90],
            ['name' => 'Bath Soap', 'code' => 'PRD-009', 'price' => 35, 'tax_percentage' => 18, 'stock_quantity' => 120],
            ['name' => 'Shampoo 200ml', 'code' => 'PRD-010', 'price' => 120, 'tax_percentage' => 18, 'stock_quantity' => 60],
        ];

        foreach ($products as $item) {
            Product::updateOrCreate(
                ['code' => $item['code']],
                Product::factory()->raw($item)
            );
        }
    }
}
