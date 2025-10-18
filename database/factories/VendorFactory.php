<?php

namespace Database\Factories;

use App\Enums\VendorStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Vendor>
 */
class VendorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->vendor(),
            'display_name' => fake()->company(),
            'status' => fake()->randomElement([VendorStatus::Active, VendorStatus::Active, VendorStatus::Active, VendorStatus::Paused, VendorStatus::Banned]),
            'onboarding_completed_at' => fake()->boolean(80) ? fake()->dateTimeBetween('-6 months', '-1 month') : null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VendorStatus::Active,
        ]);
    }

    public function banned(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VendorStatus::Banned,
        ]);
    }

    public function onboardingCompleted(): static
    {
        return $this->state(fn (array $attributes) => [
            'onboarding_completed_at' => fake()->dateTimeBetween('-6 months', '-1 month'),
        ]);
    }

    public function onboardingIncomplete(): static
    {
        return $this->state(fn (array $attributes) => [
            'onboarding_completed_at' => null,
        ]);
    }

    public function paused(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VendorStatus::Paused,
        ]);
    }
}
