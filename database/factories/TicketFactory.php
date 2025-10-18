<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Order;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $openedAt = fake()->dateTimeBetween('-60 days', 'now');
        $status = fake()->randomElement([
            TicketStatus::Open,
            TicketStatus::Open,
            TicketStatus::AwaitingCustomer,
            TicketStatus::AwaitingCustomer,
            TicketStatus::Resolved,
            TicketStatus::Resolved,
            TicketStatus::Resolved,
            TicketStatus::Closed,
            TicketStatus::Closed,
        ]);

        $firstResponseAt = null;
        $resolvedAt = null;

        if ($status !== TicketStatus::Open) {
            $slaCompliant = fake()->boolean(50);
            if ($slaCompliant) {
                $firstResponseAt = (clone $openedAt)->modify('+'.fake()->numberBetween(5, 55).' minutes');
            } else {
                $firstResponseAt = (clone $openedAt)->modify('+'.fake()->numberBetween(65, 300).' minutes');
            }
        }

        if (in_array($status, [TicketStatus::Resolved, TicketStatus::Closed])) {
            $slaCompliant = fake()->boolean(70);
            if ($slaCompliant) {
                $resolvedAt = (clone $openedAt)->modify('+'.fake()->numberBetween(1, 48).' hours');
            } else {
                $resolvedAt = (clone $openedAt)->modify('+'.fake()->numberBetween(73, 240).' hours');
            }
        }

        return [
            'order_id' => fake()->boolean(70) ? Order::factory() : null,
            'vendor_id' => fake()->boolean(60) ? Vendor::factory() : null,
            'priority' => fake()->randomElement([
                TicketPriority::Low,
                TicketPriority::Low,
                TicketPriority::Normal,
                TicketPriority::Normal,
                TicketPriority::Normal,
                TicketPriority::Normal,
                TicketPriority::Normal,
                TicketPriority::High,
                TicketPriority::High,
                TicketPriority::Urgent,
            ]),
            'status' => $status,
            'opened_at' => $openedAt,
            'first_response_at' => $firstResponseAt,
            'resolved_at' => $resolvedAt,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketStatus::Open,
            'first_response_at' => null,
            'resolved_at' => null,
        ]);
    }

    public function resolved(): static
    {
        return $this->state(function (array $attributes) {
            $firstResponseAt = (clone $attributes['opened_at'])->modify('+'.fake()->numberBetween(10, 60).' minutes');
            $resolvedAt = (clone $attributes['opened_at'])->modify('+'.fake()->numberBetween(2, 48).' hours');

            return [
                'status' => TicketStatus::Resolved,
                'first_response_at' => $firstResponseAt,
                'resolved_at' => $resolvedAt,
            ];
        });
    }

    public function slaBreached(): static
    {
        return $this->state(function (array $attributes) {
            $firstResponseAt = (clone $attributes['opened_at'])->modify('+'.fake()->numberBetween(120, 300).' minutes');

            return [
                'first_response_at' => $firstResponseAt,
            ];
        });
    }

    public function urgent(): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => TicketPriority::Urgent,
        ]);
    }
}
