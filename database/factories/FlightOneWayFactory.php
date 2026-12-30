<?php

namespace Database\Factories;

use App\Models\FlightOneWay;
use App\Models\FlightSearchOneWay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FlightOneWay>
 */
class FlightOneWayFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'flight_search_one_way_id' => FlightSearchOneWay::factory(),
            'class' => fake()->randomElement(['Y', 'C', 'F', 'W']),
            'value' => fake()->randomFloat(2, 20, 1500),
            'trip_duration' => fake()->numberBetween(45, 900),
            'departure_at' => fake()->dateTimeBetween('+1 day', '+3 months'),
            'ticket_link' => fake()->url(),
        ];
    }
}
