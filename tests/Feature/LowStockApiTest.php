<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LowStockApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_products_below_configured_default_threshold(): void
    {
        config(['inventory.low_stock_threshold' => 10]);

        Product::factory()->lowStock(2)->create(['name' => 'Eggs']);
        Product::factory()->lowStock(9)->create(['name' => 'Bread']);
        Product::factory()->create(['name' => 'At Threshold', 'stock_quantity' => 10]);
        Product::factory()->create(['name' => 'Well Stocked', 'stock_quantity' => 50]);

        $response = $this->getJson('/api/products/low-stock');

        $response->assertOk()
            ->assertJsonPath('threshold', 10)
            ->assertJsonPath('total_products', 2)
            ->assertJsonPath('data.0.name', 'Eggs')
            ->assertJsonPath('data.1.name', 'Bread');
    }

    public function test_it_allows_overriding_threshold_via_query_parameter(): void
    {
        Product::factory()->lowStock(4)->create(['name' => 'Milk']);
        Product::factory()->create(['name' => 'Sugar', 'stock_quantity' => 12]);
        Product::factory()->create(['name' => 'Rice', 'stock_quantity' => 25]);

        $response = $this->getJson('/api/products/low-stock?threshold=15');

        $response->assertOk()
            ->assertJsonPath('threshold', 15)
            ->assertJsonPath('total_products', 2)
            ->assertJsonPath('data.0.name', 'Milk')
            ->assertJsonPath('data.1.name', 'Sugar');
    }

    public function test_it_validates_threshold_parameter(): void
    {
        $this->getJson('/api/products/low-stock?threshold=-5')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['threshold']);
    }
}
