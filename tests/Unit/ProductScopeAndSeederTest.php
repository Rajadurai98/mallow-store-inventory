<?php

namespace Tests\Unit;

use App\Models\Product;
use Database\Seeders\StoreOrderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductScopeAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_low_stock_scope_filters_strictly_below_threshold(): void
    {
        config(['inventory.low_stock_threshold' => 5]);

        Product::factory()->lowStock(4)->create(['name' => 'Low']);
        Product::factory()->create(['name' => 'Boundary', 'stock_quantity' => 5]);

        $lowProducts = Product::lowStock()->get();

        $this->assertCount(1, $lowProducts);
        $this->assertSame('Low', $lowProducts->first()->name);
    }

    public function test_store_order_seeder_is_idempotent_and_seeds_low_stock_products(): void
    {
        $this->seed(StoreOrderSeeder::class);
        $this->seed(StoreOrderSeeder::class);

        $this->assertDatabaseCount('products', 10);
        $this->assertDatabaseCount('customers', 10);
        $this->assertGreaterThanOrEqual(2, Product::lowStock(10)->count());
    }
}
