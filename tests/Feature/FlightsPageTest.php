<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Livewire\Vols\Filters\PerPageFilter;
use App\Livewire\Vols\Filters\SearchFilter;
use App\Livewire\Vols\Lists\FlightsList;
use App\Livewire\Vols\Pages\VolsPage;
use App\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class FlightsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_english_flights_page_renders_with_seo_tags_and_livewire_components(): void
    {
        $response = $this->get(route('flights-page', ['locale' => 'en']));

        $response
            ->assertOk()
            ->assertSeeLivewire(VolsPage::class)
            ->assertSeeLivewire(FlightsList::class)
            ->assertSeeLivewire(PerPageFilter::class)
            ->assertSeeLivewire(SearchFilter::class)
            ->assertSee('<html lang="en">', false)
            ->assertSee('<link rel="canonical" href="'.route('flights-page', ['locale' => 'en']).'">', false)
            ->assertSee('<link rel="alternate" hreflang="en" href="'.route('flights-page', ['locale' => 'en']).'">', false)
            ->assertSee('<link rel="alternate" hreflang="ca" href="'.route('flights-page', ['locale' => 'ca']).'">', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="'.route('flights-page', ['locale' => 'en']).'">', false)
            ->assertSee('Flight Search')
            ->assertSee('Start a flight search');
    }

    public function test_catalan_flights_page_renders_localized_content_and_canonical_tag(): void
    {
        $response = $this->get(route('flights-page', ['locale' => 'ca']));

        $response
            ->assertOk()
            ->assertSee('<html lang="ca">', false)
            ->assertSee('<link rel="canonical" href="'.route('flights-page', ['locale' => 'ca']).'">', false)
            ->assertSee('Cercador de vols')
            ->assertSee('Comença una cerca de vols')
            ->assertSee('Reinicia filtres');
    }

    public function test_unsupported_locale_prefix_returns_not_found(): void
    {
        $this->get('/fr')->assertNotFound();
    }

    public function test_set_locale_middleware_preserves_locale_from_livewire_referer(): void
    {
        $request = HttpRequest::create('/livewire-abc/update', 'POST');
        $request->headers->set('X-Livewire', 'true');
        $request->headers->set('Referer', 'http://localhost/ca');

        (new SetLocale)->handle($request, function (): Response {
            $this->assertSame('ca', App::getLocale());

            return new Response;
        });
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

    public function test_flights_list_fetches_caches_and_displays_flights_without_writing_to_database(): void
    {
        Http::preventStrayRequests();
        Cache::flush();
        config()->set('services.travelpayouts.token', 'test-token');
        config()->set('services.travelpayouts.endpoint', 'https://api.travelpayouts.com/graphql/v1/query');

        City::factory()->create(['code' => 'BCN', 'name' => 'Barcelona', 'has_flightable_airport' => true]);
        City::factory()->create(['code' => 'ROM', 'name' => 'Rome', 'has_flightable_airport' => true]);
        $depart = now()->addMonth()->startOfMonth()->addDays(4)->toDateString();
        $expectedMonth = now()->addMonth()->startOfMonth()->toDateString();
        $cacheKey = FlightsList::cacheKey('BCN', 'ROM', $depart, true);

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
            ->assertDontSee(__('flights.empty_filtered'))
            ->call('onFiltersUpdated', ['search' => '89,50'])
            ->assertSee('89,50 €');

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($expectedMonth): bool {
            return $request->hasHeader('X-Access-Token', 'test-token')
                && data_get($request->data(), 'variables.origin') === 'BCN'
                && data_get($request->data(), 'variables.destination') === 'ROM'
                && data_get($request->data(), 'variables.departMonths') === [$expectedMonth]
                && data_get($request->data(), 'variables.noLowcost') === true;
        });

        $this->assertTrue(Cache::has($cacheKey));
        $this->assertDatabaseCount('flight_search_one_ways', 0);
        $this->assertDatabaseCount('flight_one_ways', 0);
    }

    public function test_flights_list_handles_missing_token_without_caching_or_persisting(): void
    {
        Http::preventStrayRequests();
        Cache::flush();
        config()->set('services.travelpayouts.token', '');

        City::factory()->create(['code' => 'BCN', 'name' => 'Barcelona', 'has_flightable_airport' => true]);
        City::factory()->create(['code' => 'MAD', 'name' => 'Madrid', 'has_flightable_airport' => true]);
        $depart = now()->addWeek()->toDateString();

        Livewire::test(FlightsList::class)
            ->call('onFlightsSearch', 'BCN', 'MAD', $depart, true)
            ->assertSee('TRAVELPAYOUTS_API_TOKEN');

        $this->assertFalse(Cache::has(FlightsList::cacheKey('BCN', 'MAD', $depart, true)));
        $this->assertDatabaseCount('flight_search_one_ways', 0);
        $this->assertDatabaseCount('flight_one_ways', 0);
    }

    public function test_flights_list_handles_connection_failure_gracefully(): void
    {
        Http::preventStrayRequests();
        Cache::flush();
        config()->set('services.travelpayouts.token', 'test-token');
        config()->set('services.travelpayouts.endpoint', 'https://api.travelpayouts.com/graphql/v1/query');

        City::factory()->create(['code' => 'BCN', 'name' => 'Barcelona', 'has_flightable_airport' => true]);
        City::factory()->create(['code' => 'MAD', 'name' => 'Madrid', 'has_flightable_airport' => true]);
        $depart = now()->addWeek()->toDateString();

        Http::fake([
            'https://api.travelpayouts.com/graphql/v1/query' => Http::failedConnection(),
        ]);

        Livewire::test(FlightsList::class)
            ->call('onFlightsSearch', 'BCN', 'MAD', $depart, true)
            ->assertSee(__('flights.errors.connection_failed'));

        $this->assertFalse(Cache::has(FlightsList::cacheKey('BCN', 'MAD', $depart, true)));
        $this->assertDatabaseCount('flight_search_one_ways', 0);
        $this->assertDatabaseCount('flight_one_ways', 0);
    }

    public function test_flights_list_reports_unauthorized_api_token_clearly(): void
    {
        Http::preventStrayRequests();
        Cache::flush();
        config()->set('services.travelpayouts.token', 'invalid-token');
        config()->set('services.travelpayouts.endpoint', 'https://api.travelpayouts.com/graphql/v1/query');

        City::factory()->create(['code' => 'BCN', 'name' => 'Barcelona', 'has_flightable_airport' => true]);
        City::factory()->create(['code' => 'MAD', 'name' => 'Madrid', 'has_flightable_airport' => true]);
        $depart = now()->addWeek()->toDateString();

        Http::fake([
            'https://api.travelpayouts.com/graphql/v1/query' => Http::response('Unauthorized', 401),
        ]);

        Livewire::test(FlightsList::class)
            ->call('onFlightsSearch', 'BCN', 'MAD', $depart, true)
            ->assertSee('HTTP 401')
            ->assertSee('TRAVELPAYOUTS_API_TOKEN');

        $this->assertFalse(Cache::has(FlightsList::cacheKey('BCN', 'MAD', $depart, true)));
        $this->assertDatabaseCount('flight_search_one_ways', 0);
        $this->assertDatabaseCount('flight_one_ways', 0);
    }

    public function test_flights_list_filters_paginates_and_resets_cached_offers(): void
    {
        Cache::flush();
        $depart = '2027-02-10';
        $cacheKey = FlightsList::cacheKey('BCN', 'PAR', $depart, true);

        Cache::put($cacheKey, [
            [
                'class' => 'Y',
                'value' => 55.00,
                'trip_duration' => 105,
                'departure_at' => '2027-02-10 08:00:00',
                'ticket_link' => 'https://example.com/1',
            ],
            [
                'class' => 'C',
                'value' => 240.00,
                'trip_duration' => 110,
                'departure_at' => '2027-02-10 09:00:00',
                'ticket_link' => 'https://example.com/2',
            ],
            ...array_map(fn (int $index): array => [
                'class' => 'Y',
                'value' => 110.00 + $index,
                'trip_duration' => 120,
                'departure_at' => '2027-02-10 10:00:00',
                'ticket_link' => "https://example.com/flight-{$index}",
            ], range(1, 5)),
        ], now()->addMinutes(15));

        Livewire::test(FlightsList::class)
            ->set('origin', 'BCN')
            ->set('destination', 'PAR')
            ->set('depart', $depart)
            ->set('noLowcost', true)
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
