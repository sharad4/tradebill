<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cities = ['New York', 'Los Angeles', 'Chicago', 'Houston', 'Phoenix', 'Philadelphia', 'San Antonio'];

        // return [
        //     'title'       => fake()->sentence(4),
        //     'description' => fake()->paragraph(),
        //     'date'        => fake()->dateTimeBetween('+1 week', '+6 months'),
        //     'location'    => fake()->randomElement($cities) . ', ' . fake()->stateAbbr(),
        //     'created_by'  => User::factory()->organizer(),
        // ];

        return [
            'title'       => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'date'        => $this->faker->dateTimeBetween('+1 week', '+6 months'),
            'location'    => $this->faker->randomElement($cities) . ', ' . $this->faker->stateAbbr(),
            'created_by'  => User::factory()->organizer(),
        ];
    
    }
}
