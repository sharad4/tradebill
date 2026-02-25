<?php

namespace Database\Factories;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
      return [
           // 'user_id'   => User::factory()->customer(),
            'ticket_id' => Ticket::factory(),
            'quantity'  => $this->faker->numberBetween(1, 5),
            'status'    => $this->faker->randomElement(['pending', 'confirmed', 'cancelled']),
        ];

        // return [
        //     'ticket_id' => Ticket::factory(),
        //     'quantity'  => $this->faker->numberBetween(1, 5),
        //     'status'    => $this->faker->randomElement(['pending', 'confirmed', 'cancelled']),
        // ];
    }

    public function confirmed(): static
    {
        return $this->state(['status' => 'confirmed']);
    }

    public function pending(): static
    {
        return $this->state(['status' => 'pending']);
    }
}
