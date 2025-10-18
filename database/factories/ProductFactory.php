<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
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
        $priceCents = fake()->numberBetween(1000, 50000);
        $costCents = (int) ($priceCents * fake()->numberBetween(50, 80) / 100);

        return [
            'vendor_id' => Vendor::factory(),
            'category_id' => Category::factory(),
            'name' => fake()->words(3, true),
            'sku' => strtoupper(fake()->bothify('??###??###')),
            'price_cents' => $priceCents,
            'cost_cents' => $costCents,
            'stock' => fake()->numberBetween(0, 100),
            'is_active' => fake()->boolean(90),
            'rating' => fake()->boolean(70) ? fake()->randomFloat(2, 1.00, 5.00) : null,
        ];
    }

    public function lowStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => fake()->numberBetween(1, 9),
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }

    public function withoutRating(): static
    {
        return $this->state(fn (array $attributes) => [
            'rating' => null,
        ]);
    }

    public function withRating(): static
    {
        return $this->state(fn (array $attributes) => [
            'rating' => fake()->randomFloat(2, 1.00, 5.00),
        ]);
    }
}
