<?php

namespace Database\Factories;

use App\Enums\Platform;
use App\Enums\ReturnCondition;
use App\Enums\ScanType;
use App\Models\Product;
use App\Models\Scan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Scan>
 */
class ScanFactory extends Factory
{
    /**
     * Define the model's default state: a dispatch scan.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'qr_id' => fake()->unique()->bothify('QR-########'),
            'type' => ScanType::Dispatch,
            'return_condition' => null,
            'product_id' => Product::factory(),
            'platform' => fake()->randomElement(Platform::cases()),
            'quantity' => 1,
            'note' => null,
            'scanned_at' => now(),
        ];
    }

    public function onPlatform(Platform $platform): static
    {
        return $this->state(fn (array $attributes) => ['platform' => $platform]);
    }

    public function at(CarbonInterface $scannedAt): static
    {
        return $this->state(fn (array $attributes) => ['scanned_at' => $scannedAt]);
    }

    /**
     * A return of the given dispatch: same QR, product and platform.
     */
    public function returnOf(Scan $dispatch, ReturnCondition $condition = ReturnCondition::Good): static
    {
        return $this->state(fn (array $attributes) => [
            'qr_id' => $dispatch->qr_id,
            'type' => ScanType::Return,
            'return_condition' => $condition,
            'product_id' => $dispatch->product_id,
            'platform' => $dispatch->platform,
        ]);
    }
}
