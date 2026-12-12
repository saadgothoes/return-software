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
            'name' => fake()->unique()->words(3, true),
            'sku' => fake()->unique()->bothify('SKU-####??'),
            'weight_grams' => fake()->numberBetween(50, 3000),
            'cost_price' => fake()->randomFloat(2, 100, 2000),
            'sale_price' => fake()->randomFloat(2, 2000, 5000),
            'stock' => 10,
            'low_stock_level' => 5,
            'notes' => null,
        ];
    }

    /**
     * Set the current stock. `stock` is not mass assignable, so this goes through the factory only.
     */
    public function withStock(int $stock): static
    {
        return $this->state(fn (array $attributes) => ['stock' => $stock]);
    }

    public function outOfStock(): static
    {
        return $this->withStock(0);
    }
}
