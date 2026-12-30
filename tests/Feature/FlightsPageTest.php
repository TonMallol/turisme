<?php

namespace Tests\Feature;

use App\Livewire\Vols\Filters\PerPageFilter;
use App\Livewire\Vols\Filters\SearchFilter;
use App\Livewire\Vols\Lists\FlightsList;
use App\Livewire\Vols\Pages\VolsPage;
use App\Models\City;
use App\Models\FlightOneWay;
use App\Models\FlightSearchOneWay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class FlightsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_flights_page_renders_successfully_with_livewire_components(): void
    {
        $response = $this->get(route('flights-page'));

        $response
            ->assertOk()
            ->assertSeeLivewire(VolsPage::class)
            ->assertSeeLivewire(FlightsList::class)
            ->assertSeeLivewire(PerPageFilter::class)
            ->assertSeeLivewire(SearchFilter::class)
            ->assertSee('Cercador de vols')
            ->assertSee('Comença una cerca de vols')
            ->assertDontSee('No hay productos');
    }

    public function test_vols_page_suggests_only_flightable_cities_and_selects_code(): void
    {
        City::factory()->create([
            'code' => 'BCN',
            'name' => 'Barcelona',
            'country_code' => 'ES',
            'has_flightable_airport' => true,
        ]);
        City::factory()->create([
            'code' => 'BZZ',
            'name' => 'Barceloneta',
            'country_code' => 'ES',
            'has_flightable_airport' => false,
        ]);

        Livewire::test(VolsPage::class)
            ->set('originQuery', 'Barce')
            ->assertSee('Barcelona')
            ->assertDontSee('Barceloneta')
            ->call('selectOrigin', 'BCN')
            ->assertSet('origin', 'BCN')
            ->assertSet('originQuery', 'Barcelona (BCN)')
            ->assertSet('showOriginSuggestions', false);
    }

    public function test_vols_page_validates_search_inputs(): void
    {
        City::factory()->create(['code' => 'BCN', 'name' => 'Barcelona', 'has_flightable_airport' => true]);

        Livewire::test(VolsPage::class)
            ->set('originQuery', 'BCN')
            ->set('destinationQuery', 'BCN')
            ->set('depart', now()->subDay()->toDateString())
            ->call('search')
            ->assertHasErrors(['destination' => 'different', 'depart' => 'after_or_equal']);
    }

    public function test_vols_page_dispatches_search_to_flights_list_with_direct_iata_codes(): void
    {
        City::factory()->create(['code' => 'BCN', 'name' => 'Barcelona', 'has_flightable_airport' => true]);
        City::factory()->create(['code' => 'MAD', 'name' => 'Madrid', 'has_flightable_airport' => true]);
        $depart = now()->addWeek()->toDateString();

        Livewire::test(VolsPage::class)
            ->set('originQuery', 'bcn')
            ->set('destinationQuery', 'mad')
            ->set('depart', $depart)
            ->set('noLowcost', false)
            ->call('search')
            ->assertHasNoErrors()
            ->assertDispatchedTo(
                FlightsList::class,
                'flights-search',
                origin: 'BCN',
                destination: 'MAD',
                depart: $depart,
                noLowcost: false,
            );
    }

    public function test_flights_list_fetches_persists_and_displays_flights_from_travelpayouts(): void
    {
        Http::preventStrayRequests();
        config()->set('services.travelpayouts.token', 'test-token');
        config()->set('services.travelpayouts.endpoint', 'https://api.travelpayouts.com/graphql/v1/query');

        City::factory()->create(['code' => 'BCN', 'name' => 'Barcelona', 'has_flightable_airport' => true]);
        City::factory()->create(['code' => 'ROM', 'name' => 'Rome', 'has_flightable_airport' => true]);
        $depart = now()->addMonth()->startOfMonth()->addDays(4)->toDateString();
        $expectedMonth = now()->addMonth()->startOfMonth()->toDateString();

        Http::fake([
            'https://api.travelpayouts.com/graphql/v1/query' => Http::response([
                'data' => [
                    'prices_one_way' => [
                        [
                            'departure_at' => '2027-02-10T09:30:00Z',
                            'value' => 89.5,
                            'trip_duration' => 115,
                            'ticket_link' => '/search/BCN1002ROM1',
                        ],
                    ],
                ],
            ]),
        ]);

        Livewire::test(FlightsList::class)
            ->call('onFlightsSearch', 'BCN', 'ROM', $depart, true)
            ->assertSee('BCN')
            ->assertSee('ROM')
            ->assertSee('89,50 €')
            ->assertSee('1h 55m')
            ->assertSee('https://www.aviasales.com/search/BCN1002ROM1')
            ->assertDontSee('No s\'han trobat vols');

        Http::assertSent(function (Request $request) use ($expectedMonth): bool {
            return $request->hasHeader('X-Access-Token', 'test-token')
                && data_get($request->data(), 'variables.origin') === 'BCN'
                && data_get($request->data(), 'variables.destination') === 'ROM'
                && data_get($request->data(), 'variables.departMonths') === [$expectedMonth]
                && data_get($request->data(), 'variables.noLowcost') === true;
        });

        $this->assertDatabaseCount('flight_search_one_ways', 1);
        $this->assertDatabaseCount('flight_one_ways', 1);
        $this->assertDatabaseHas('flight_one_ways', [
            'trip_duration' => 115,
            'ticket_link' => 'https://www.aviasales.com/search/BCN1002ROM1',
        ]);
    }

    public function test_flights_list_handles_missing_token_without_persisting_search(): void
    {
        Http::preventStrayRequests();
        config()->set('services.travelpayouts.token', '');

        City::factory()->create(['code' => 'BCN', 'name' => 'Barcelona', 'has_flightable_airport' => true]);
        City::factory()->create(['code' => 'MAD', 'name' => 'Madrid', 'has_flightable_airport' => true]);

        Livewire::test(FlightsList::class)
            ->call('onFlightsSearch', 'BCN', 'MAD', now()->addWeek()->toDateString(), true)
            ->assertSee('TRAVELPAYOUTS_API_TOKEN');

        $this->assertDatabaseCount('flight_search_one_ways', 0);
        $this->assertDatabaseCount('flight_one_ways', 0);
    }

    public function test_flights_list_handles_connection_failure_gracefully(): void
    {
        Http::preventStrayRequests();
        config()->set('services.travelpayouts.token', 'test-token');
        config()->set('services.travelpayouts.endpoint', 'https://api.travelpayouts.com/graphql/v1/query');

        City::factory()->create(['code' => 'BCN', 'name' => 'Barcelona', 'has_flightable_airport' => true]);
        City::factory()->create(['code' => 'MAD', 'name' => 'Madrid', 'has_flightable_airport' => true]);

        Http::fake([
            'https://api.travelpayouts.com/graphql/v1/query' => Http::failedConnection(),
        ]);

        Livewire::test(FlightsList::class)
            ->call('onFlightsSearch', 'BCN', 'MAD', now()->addWeek()->toDateString(), true)
            ->assertSee('No s\'ha pogut connectar amb el servei de vols.');

        $this->assertDatabaseCount('flight_search_one_ways', 0);
        $this->assertDatabaseCount('flight_one_ways', 0);
    }

    public function test_flights_list_reports_unauthorized_api_token_clearly(): void
    {
        Http::preventStrayRequests();
        config()->set('services.travelpayouts.token', 'invalid-token');
        config()->set('services.travelpayouts.endpoint', 'https://api.travelpayouts.com/graphql/v1/query');

        City::factory()->create(['code' => 'BCN', 'name' => 'Barcelona', 'has_flightable_airport' => true]);
        City::factory()->create(['code' => 'MAD', 'name' => 'Madrid', 'has_flightable_airport' => true]);

        Http::fake([
            'https://api.travelpayouts.com/graphql/v1/query' => Http::response('Unauthorized', 401),
        ]);

        Livewire::test(FlightsList::class)
            ->call('onFlightsSearch', 'BCN', 'MAD', now()->addWeek()->toDateString(), true)
            ->assertSee('HTTP 401')
            ->assertSee('TRAVELPAYOUTS_API_TOKEN');

        $this->assertDatabaseCount('flight_search_one_ways', 0);
        $this->assertDatabaseCount('flight_one_ways', 0);
    }

    public function test_flights_list_filters_paginates_and_resets_filters(): void
    {
        $search = FlightSearchOneWay::factory()->create([
            'origin' => 'BCN',
            'destination' => 'PAR',
        ]);
        FlightOneWay::factory()->for($search, 'search')->create([
            'class' => 'Y',
            'value' => 55.00,
        ]);
        FlightOneWay::factory()->for($search, 'search')->create([
            'class' => 'C',
            'value' => 240.00,
        ]);
        FlightOneWay::factory()->count(5)->for($search, 'search')->create([
            'class' => 'Y',
            'value' => 110.00,
        ]);

        Livewire::test(FlightsList::class)
            ->set('searchId', $search->id)
            ->assertSee('55,00 €')
            ->assertDontSee('240,00 €')
            ->call('onFiltersUpdated', ['perPage' => 4])
            ->assertSet('perPage', 4)
            ->call('onFiltersUpdated', ['search' => '240'])
            ->assertSee('240,00 €')
            ->assertDontSee('55,00 €')
            ->call('onResetFilters')
            ->assertSet('search', '')
            ->assertSet('perPage', FlightsList::DEFAULT_PER_PAGE)
            ->assertDispatched('flights-filters-reset');
    }

    public function test_filter_components_dispatch_updates_and_reset_on_event(): void
    {
        Livewire::test(PerPageFilter::class)
            ->set('perPage', 12)
            ->assertDispatchedTo(FlightsList::class, 'filters-updated', filters: ['perPage' => 12])
            ->dispatch('flights-filters-reset')
            ->assertSet('perPage', FlightsList::DEFAULT_PER_PAGE);

        Livewire::test(SearchFilter::class)
            ->set('search', 'BCN')
            ->assertDispatchedTo(FlightsList::class, 'filters-updated', filters: ['search' => 'BCN'])
            ->dispatch('flights-filters-reset')
            ->assertSet('search', '');
    }
}
