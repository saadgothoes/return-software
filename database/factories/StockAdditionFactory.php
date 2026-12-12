<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\StockAddition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockAddition>
 */
class StockAdditionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'quantity' => fake()->numberBetween(1, 100),
            'note' => null,
        ];
    }
}
