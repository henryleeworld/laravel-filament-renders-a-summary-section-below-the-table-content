<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotalCents = fake()->numberBetween(2000, 50000);
        $discountCents = fake()->boolean(30) ? (int) ($subtotalCents * fake()->numberBetween(5, 30) / 100) : 0;
        $platformFeeCents = (int) ($subtotalCents * 0.10);
        $taxCents = (int) ($subtotalCents * 0.08);
        $shippingCents = fake()->numberBetween(500, 2000);
        $totalCents = $subtotalCents - $discountCents + $taxCents + $shippingCents;

        $status = fake()->randomElement([
            OrderStatus::Paid,
            OrderStatus::Paid,
            OrderStatus::Paid,
            OrderStatus::Paid,
            OrderStatus::Paid,
            OrderStatus::Paid,
            OrderStatus::Fulfilled,
            OrderStatus::Fulfilled,
            OrderStatus::Pending,
            OrderStatus::Refunded,
            OrderStatus::Cancelled,
        ]);

        $createdAt = fake()->dateTimeBetween('-90 days', 'now');
        $paidAt = null;
        $fulfilledAt = null;
        $refundedAt = null;

        if (in_array($status, [OrderStatus::Paid, OrderStatus::Fulfilled, OrderStatus::Refunded])) {
            $paidAt = fake()->dateTimeBetween($createdAt, 'now');
        }

        if ($status === OrderStatus::Fulfilled) {
            $fulfilledAt = fake()->dateTimeBetween($paidAt, 'now');
        }

        if ($status === OrderStatus::Refunded) {
            $refundedAt = fake()->dateTimeBetween($paidAt, 'now');
        }

        return [
            'customer_id' => User::factory()->customer(),
            'vendor_id' => Vendor::factory(),
            'status' => $status,
            'subtotal_cents' => $subtotalCents,
            'discount_cents' => $discountCents,
            'platform_fee_cents' => $platformFeeCents,
            'tax_cents' => $taxCents,
            'shipping_cents' => $shippingCents,
            'total_cents' => $totalCents,
            'coupon_id' => $discountCents > 0 ? Coupon::factory() : null,
            'paid_at' => $paidAt,
            'fulfilled_at' => $fulfilledAt,
            'refunded_at' => $refundedAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Cancelled,
            'paid_at' => null,
            'fulfilled_at' => null,
            'refunded_at' => null,
        ]);
    }

    public function fulfilled(): static
    {
        return $this->state(function (array $attributes) {
            $paidAt = fake()->dateTimeBetween($attributes['created_at'], 'now');
            $fulfilledAt = fake()->dateTimeBetween($paidAt, 'now');

            return [
                'status' => OrderStatus::Fulfilled,
                'paid_at' => $paidAt,
                'fulfilled_at' => $fulfilledAt,
                'refunded_at' => null,
            ];
        });
    }

    public function paid(): static
    {
        return $this->state(function (array $attributes) {
            $paidAt = fake()->dateTimeBetween($attributes['created_at'], 'now');

            return [
                'status' => OrderStatus::Paid,
                'paid_at' => $paidAt,
                'fulfilled_at' => null,
                'refunded_at' => null,
            ];
        });
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Pending,
            'paid_at' => null,
            'fulfilled_at' => null,
            'refunded_at' => null,
        ]);
    }

    public function refunded(): static
    {
        return $this->state(function (array $attributes) {
            $paidAt = fake()->dateTimeBetween($attributes['created_at'], 'now');
            $refundedAt = fake()->dateTimeBetween($paidAt, 'now');

            return [
                'status' => OrderStatus::Refunded,
                'paid_at' => $paidAt,
                'fulfilled_at' => null,
                'refunded_at' => $refundedAt,
            ];
        });
    }
}
