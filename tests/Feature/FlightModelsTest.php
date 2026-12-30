<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\FlightOneWay;
use App\Models\FlightSearchOneWay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FlightModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_city_casts_has_flightable_airport_as_boolean(): void
    {
        $city = City::factory()->create([
            'code' => 'BCN',
            'name' => 'Barcelona',
            'country_code' => 'ES',
            'has_flightable_airport' => 1,
        ])->refresh();

        $this->assertModelExists($city);
        $this->assertSame('BCN', $city->code);
        $this->assertTrue($city->has_flightable_airport);
    }

    public function test_flight_search_one_way_casts_depart_and_relates_to_flights(): void
    {
        $search = FlightSearchOneWay::factory()->create([
            'origin' => 'BCN',
            'destination' => 'MAD',
            'depart' => '2027-01-15',
        ]);
        $flights = FlightOneWay::factory()
            ->count(2)
            ->for($search, 'search')
            ->create();

        $search->refresh();

        $this->assertInstanceOf(Carbon::class, $search->depart);
        $this->assertSame('2027-01-15', $search->depart->toDateString());
        $this->assertCount(2, $search->flights);
        $this->assertSame(
            $flights->pluck('id')->sort()->values()->all(),
            $search->flights->pluck('id')->sort()->values()->all(),
        );
    }

    public function test_flight_one_way_casts_attributes_and_belongs_to_search(): void
    {
        $search = FlightSearchOneWay::factory()->create([
            'origin' => 'BCN',
            'destination' => 'ROM',
        ]);
        $flight = FlightOneWay::factory()->for($search, 'search')->create([
            'class' => 'Y',
            'value' => 129.5,
            'trip_duration' => 115,
            'departure_at' => '2027-02-10 09:30:00',
            'ticket_link' => 'https://example.com/ticket/1',
        ])->refresh();

        $this->assertSame('129.50', $flight->value);
        $this->assertSame(115, $flight->trip_duration);
        $this->assertInstanceOf(Carbon::class, $flight->departure_at);
        $this->assertSame('2027-02-10 09:30:00', $flight->departure_at->format('Y-m-d H:i:s'));
        $this->assertTrue($flight->search->is($search));
    }

    public function test_deleting_flight_search_cascades_to_its_flights(): void
    {
        $search = FlightSearchOneWay::factory()->create();
        $flight = FlightOneWay::factory()->for($search, 'search')->create();

        $search->delete();

        $this->assertModelMissing($search);
        $this->assertModelMissing($flight);
    }
}
