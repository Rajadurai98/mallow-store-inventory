<?php

namespace Tests\Feature;

use App\Jobs\SendOrderConfirmation;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_order_calculates_totals_deducts_stock_and_dispatches_job(): void
    {
        Queue::fake();

        $toothpaste = Product::factory()->create([
            'name' => 'Colgate Toothpaste',
            'code' => 'PRD-101',
            'price' => 50.00,
            'tax_percentage' => 8.00,
            'stock_quantity' => 20,
        ]);

        $biscuit = Product::factory()->create([
            'name' => 'Parle-G Biscuit',
            'code' => 'PRD-102',
            'price' => 10.00,
            'tax_percentage' => 5.00,
            'stock_quantity' => 30,
        ]);

        $payload = [
            'customer' => [
                'name' => 'Thomas',
                'email' => 'thomas@example.com',
            ],
            'items' => [
                ['product_id' => $toothpaste->id, 'quantity' => 2],
                ['product_id' => $biscuit->id, 'quantity' => 5],
            ],
        ];

        $response = $this->postJson('/api/orders', $payload);

        $response->assertCreated()
            ->assertJsonPath('message', 'Order created successfully.')
            ->assertJsonPath('data.customer.email', 'thomas@example.com')
            ->assertJsonPath('data.subtotal', '150.00')
            ->assertJsonPath('data.tax_amount', '10.50')
            ->assertJsonPath('data.grand_total', '160.50');

        $this->assertDatabaseHas('customers', [
            'name' => 'Thomas',
            'email' => 'thomas@example.com',
        ]);

        $orderId = $response->json('data.id');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'subtotal' => 150.00,
            'tax_amount' => 10.50,
            'grand_total' => 160.50,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'product_id' => $toothpaste->id,
            'quantity' => 2,
            'unit_price' => 50.00,
            'tax_percentage' => 8.00,
            'line_subtotal' => 100.00,
            'tax_amount' => 8.00,
            'line_total' => 108.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'product_id' => $biscuit->id,
            'quantity' => 5,
            'unit_price' => 10.00,
            'tax_percentage' => 5.00,
            'line_subtotal' => 50.00,
            'tax_amount' => 2.50,
            'line_total' => 52.50,
        ]);

        $this->assertEquals(18, $toothpaste->fresh()->stock_quantity);
        $this->assertEquals(25, $biscuit->fresh()->stock_quantity);

        Queue::assertPushed(SendOrderConfirmation::class, function (SendOrderConfirmation $job) use ($orderId) {
            return $job->orderId === $orderId;
        });
    }

    public function test_it_reuses_existing_customer_by_normalized_email(): void
    {
        Queue::fake();

        $customer = Customer::factory()->create([
            'name' => 'Existing Customer',
            'email' => 'repeat@example.com',
        ]);

        $product = Product::factory()->create([
            'price' => 100.00,
            'tax_percentage' => 10.00,
            'stock_quantity' => 10,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'Different Name',
                'email' => '  REPEAT@example.com ',
            ],
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.customer_id', $customer->id);

        $this->assertDatabaseCount('customers', 1);
    }

    public function test_it_rejects_insufficient_stock_and_rolls_back_all_changes(): void
    {
        Queue::fake();

        $availableProduct = Product::factory()->create([
            'name' => 'Milk',
            'stock_quantity' => 10,
        ]);

        $limitedProduct = Product::factory()->create([
            'name' => 'Eggs',
            'stock_quantity' => 2,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'Alice',
                'email' => 'alice@example.com',
            ],
            'items' => [
                ['product_id' => $availableProduct->id, 'quantity' => 3],
                ['product_id' => $limitedProduct->id, 'quantity' => 5],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['stock']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('customers', 0);
        $this->assertEquals(10, $availableProduct->fresh()->stock_quantity);
        $this->assertEquals(2, $limitedProduct->fresh()->stock_quantity);

        Queue::assertNothingPushed();
    }

    public function test_it_validates_items_quantities_and_duplicate_products(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10]);

        $this->postJson('/api/orders', [
            'customer' => ['name' => 'Bob', 'email' => 'bob@example.com'],
            'items' => [],
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);

        $this->postJson('/api/orders', [
            'customer' => ['name' => 'Bob', 'email' => 'bob@example.com'],
            'items' => [
                ['product_id' => $product->id, 'quantity' => 0],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.quantity']);

        $this->postJson('/api/orders', [
            'customer' => ['name' => 'Bob', 'email' => 'bob@example.com'],
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.product_id', 'items.1.product_id']);
    }

    public function test_it_fetches_customer_order_history_by_email(): void
    {
        Queue::fake();

        $customer = Customer::factory()->create([
            'name' => 'History User',
            'email' => 'history@example.com',
        ]);

        $product = Product::factory()->create([
            'price' => 40.00,
            'tax_percentage' => 5.00,
            'stock_quantity' => 20,
        ]);

        $this->postJson('/api/orders', [
            'customer' => ['name' => $customer->name, 'email' => $customer->email],
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated();

        $this->getJson('/api/customers/orders?email=history@example.com')
            ->assertOk()
            ->assertJsonPath('customer.id', $customer->id)
            ->assertJsonCount(1, 'orders.data')
            ->assertJsonPath('orders.data.0.grand_total', '84.00');

        $this->getJson('/api/customers/orders?email=missing@example.com')
            ->assertNotFound();

        $this->getJson('/api/customers/orders?email=not-an-email')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_it_looks_up_customer_by_email(): void
    {
        $customer = Customer::factory()->create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
        ]);

        $this->getJson('/api/customers/lookup?email=jane@example.com')
            ->assertOk()
            ->assertJsonPath('data.id', $customer->id)
            ->assertJsonPath('data.name', 'Jane Doe');

        $this->getJson('/api/customers/lookup?email=unknown@example.com')
            ->assertNotFound();
    }

    public function test_send_order_confirmation_job_logs_confirmation(): void
    {
        $customer = Customer::factory()->create([
            'name' => 'Log User',
            'email' => 'log@example.com',
        ]);

        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'subtotal' => 100.00,
            'tax_amount' => 8.00,
            'grand_total' => 108.00,
        ]);

        Log::shouldReceive('info')
            ->once()
            ->withArgs(function (string $message, array $context) use ($order) {
                return $message === 'Order confirmation email sent successfully.'
                    && $context['order_id'] === $order->id
                    && $context['customer_email'] === 'log@example.com';
            });

        (new SendOrderConfirmation($order->id))->handle();
    }
}
