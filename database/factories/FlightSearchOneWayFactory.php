<?php

namespace Database\Factories;

use App\Models\FlightSearchOneWay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FlightSearchOneWay>
 */
class FlightSearchOneWayFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'origin' => strtoupper(fake()->lexify('???')),
            'destination' => strtoupper(fake()->lexify('???')),
            'depart' => fake()->dateTimeBetween('+1 day', '+3 months')->format('Y-m-d'),
        ];
    }
}
