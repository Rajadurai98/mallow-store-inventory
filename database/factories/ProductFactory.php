<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement([
                'Colgate Toothpaste',
                'Parle-G Biscuit',
                'Milk',
                'Bread',
                'Eggs',
                'Rice',
                'Sugar',
                'Cooking Oil',
                'Soap',
                'Shampoo',
            ]),

            'code' => fake()->unique()->bothify('PRD-#####'),

            'price' => fake()->randomFloat(2, 10, 500),

            'tax_percentage' => fake()->randomElement([
                5.00,
                8.00,
                12.00,
                18.00,
            ]),

            'stock_quantity' => fake()->numberBetween(15, 200),
        ];
    }

    public function lowStock(int $quantity = 3): static
    {
        return $this->state(fn () => [
            'stock_quantity' => $quantity,
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => [
            'stock_quantity' => 0,
        ]);
    }
}
