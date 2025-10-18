<?php

namespace Database\Factories;

use App\Enums\PayoutStatus;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payout>
 */
class PayoutFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $grossSalesCents = fake()->numberBetween(0, 100000);
        $platformFeesCents = (int) ($grossSalesCents * 0.10);
        $refundsCents = (int) ($grossSalesCents * fake()->numberBetween(0, 10) / 100);
        $netPayoutCents = $grossSalesCents - $platformFeesCents - $refundsCents;

        $periodStart = fake()->dateTimeBetween('-90 days', '-14 days');
        $periodEnd = (clone $periodStart)->modify('+13 days');

        return [
            'vendor_id' => Vendor::factory(),
            'period_start_date' => $periodStart,
            'period_end_date' => $periodEnd,
            'gross_sales_cents' => $grossSalesCents,
            'platform_fees_cents' => $platformFeesCents,
            'refunds_cents' => $refundsCents,
            'net_payout_cents' => $netPayoutCents,
            'status' => fake()->randomElement([
                PayoutStatus::Paid,
                PayoutStatus::Paid,
                PayoutStatus::Paid,
                PayoutStatus::Paid,
                PayoutStatus::InTransit,
                PayoutStatus::InTransit,
                PayoutStatus::Pending,
            ]),
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PayoutStatus::Failed,
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PayoutStatus::Paid,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PayoutStatus::Pending,
        ]);
    }
}
