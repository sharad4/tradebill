<?php

namespace Database\Factories;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id'      => Booking::factory()->confirmed(),
            'amount'          => $this->faker->randomFloat(2, 20, 1000),
            'status'          => 'success',
            'transaction_ref' => 'TXN-' . strtoupper(Str::random(12)),
        ];
    }
}
