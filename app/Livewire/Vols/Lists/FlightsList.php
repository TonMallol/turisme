<?php

namespace App\Livewire\Vols\Lists;

use App\Data\FlightOffer;
use App\Services\TravelpayoutsFlightsService;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

class FlightsList extends Component
{
    use WithPagination;

    public const array ALLOWED_PER_PAGE = [4, 6, 8, 12, 24];

    public const int DEFAULT_PER_PAGE = 6;

    public const int CACHE_TTL_MINUTES = 15;

    protected string $paginationTheme = 'bootstrap';

    public ?string $origin = null;

    public ?string $destination = null;

    public ?string $depart = null;

    public bool $noLowcost = true;

    public string $search = '';

    public int $perPage = self::DEFAULT_PER_PAGE;

    public ?string $errorMessage = null;

    public bool $hasSearched = false;

    #[On('flights-search')]
    public function onFlightsSearch(
        string $origin,
        string $destination,
        string $depart,
        bool $noLowcost,
        TravelpayoutsFlightsService $flightsService,
    ): void {
        $this->errorMessage = null;

        $validator = Validator::make([
            'origin' => strtoupper(trim($origin)),
            'destination' => strtoupper(trim($destination)),
            'depart' => $depart,
            'noLowcost' => $noLowcost,
        ], [
            'origin' => ['required', 'string', 'max:4', 'exists:cities,code'],
            'destination' => ['required', 'string', 'max:4', 'exists:cities,code', 'different:origin'],
            'depart' => ['required', 'date'],
            'noLowcost' => ['boolean'],
        ]);

        if ($validator->fails()) {
            $this->errorMessage = __('flights.validation.invalid_search_params');
            $this->clearActiveSearch();
            $this->hasSearched = true;
            $this->resetPage();

            return;
        }

        $validated = $validator->validated();
        $normalizedNoLowcost = (bool) $validated['noLowcost'];

        try {
            $this->fetchCachedOffers(
                origin: $validated['origin'],
                destination: $validated['destination'],
                depart: $validated['depart'],
                noLowcost: $normalizedNoLowcost,
                flightsService: $flightsService,
            );
        } catch (RuntimeException $exception) {
            $this->logApiFailure($validated['origin'], $validated['destination'], $validated['depart'], $exception);
            $this->errorMessage = $exception->getMessage();
            $this->clearActiveSearch();
            $this->hasSearched = true;
            $this->resetPage();

            return;
        }

        $this->origin = $validated['origin'];
        $this->destination = $validated['destination'];
        $this->depart = $validated['depart'];
        $this->noLowcost = $normalizedNoLowcost;
        $this->hasSearched = true;
        $this->resetPage();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    #[On('filters-updated')]
    public function onFiltersUpdated(array $filters): void
    {
        if (array_key_exists('search', $filters)) {
            $this->search = trim((string) $filters['search']);
        }

        if (array_key_exists('perPage', $filters)) {
            $perPage = (int) $filters['perPage'];

            if (in_array($perPage, self::ALLOWED_PER_PAGE, true)) {
                $this->perPage = $perPage;
            }
        }

        $this->resetPage();
    }

    #[On('reset-filters')]
    public function onResetFilters(): void
    {
        $this->search = '';
        $this->perPage = self::DEFAULT_PER_PAGE;
        $this->resetPage();

        $this->dispatch('flights-filters-reset');
    }

    public function render(TravelpayoutsFlightsService $flightsService): View
    {
        $activeSearch = null;
        $flights = null;

        if ($this->origin !== null && $this->destination !== null && $this->depart !== null) {
            try {
                $rawOffers = $this->fetchCachedOffers(
                    origin: $this->origin,
                    destination: $this->destination,
                    depart: $this->depart,
                    noLowcost: $this->noLowcost,
                    flightsService: $flightsService,
                );

                $activeSearch = [
                    'origin' => $this->origin,
                    'destination' => $this->destination,
                    'depart' => CarbonImmutable::parse($this->depart),
                ];

                $offers = $this->hydrateAndFilterOffers($rawOffers);
                $flights = $this->paginateOffers($offers);
            } catch (RuntimeException $exception) {
                $this->logApiFailure($this->origin, $this->destination, $this->depart, $exception);
                $this->errorMessage = $exception->getMessage();
            }
        }

        return view('livewire.vols.lists.flights-list', [
            'activeSearch' => $activeSearch,
            'flights' => $flights,
        ]);
    }

    /**
     * Fetch normalized flight arrays using a short-lived cache entry.
     *
     * @return list<array{
     *     class: string|null,
     *     value: float,
     *     trip_duration: int|null,
     *     departure_at: string,
     *     ticket_link: string,
     * }>
     *
     * @throws RuntimeException
     */
    private function fetchCachedOffers(
        string $origin,
        string $destination,
        string $depart,
        bool $noLowcost,
        TravelpayoutsFlightsService $flightsService,
    ): array {
        $cacheKey = self::cacheKey($origin, $destination, $depart, $noLowcost);

        /** @var list<array{class: string|null, value: float, trip_duration: int|null, departure_at: string, ticket_link: string}> */
        return Cache::remember(
            $cacheKey,
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            function () use ($origin, $destination, $depart, $noLowcost, $flightsService): array {
                $results = $flightsService->searchOneWay(
                    origin: $origin,
                    destination: $destination,
                    departDate: $depart,
                    limit: 30,
                    noLowcost: $noLowcost,
                );

                return array_values(array_filter(
                    $results,
                    fn (array $flight): bool => $flight['ticket_link'] !== '',
                ));
            },
        );
    }

    /**
     * @param  list<array{
     *     class: string|null,
     *     value: float,
     *     trip_duration: int|null,
     *     departure_at: string,
     *     ticket_link: string,
     * }>  $rawOffers
     * @return Collection<int, FlightOffer>
     */
    private function hydrateAndFilterOffers(array $rawOffers): Collection
    {
        $offers = collect($rawOffers)
            ->map(fn (array $offer): FlightOffer => FlightOffer::fromArray(
                (string) $this->origin,
                (string) $this->destination,
                $offer,
            ));

        if ($this->search !== '') {
            $needle = Str::lower($this->search);

            $offers = $offers->filter(function (FlightOffer $offer) use ($needle): bool {
                $haystack = Str::lower(implode(' ', array_filter([
                    $offer->origin,
                    $offer->destination,
                    $offer->class,
                    $offer->class !== null ? __('flights.class_labels.'.$offer->class) : null,
                    number_format($offer->value, 2, '.', ''),
                    number_format($offer->value, 2, ',', '.'),
                    $offer->departureAt->format('d/m/Y H:i'),
                    $offer->departureAt->format('Y-m-d'),
                    $offer->ticketLink,
                ])));

                return str_contains($haystack, $needle);
            });
        }

        return $offers
            ->sort(fn (FlightOffer $a, FlightOffer $b): int => ($a->value <=> $b->value)
                ?: ($a->departureAt->timestamp <=> $b->departureAt->timestamp))
            ->values();
    }

    /**
     * @param  Collection<int, FlightOffer>  $offers
     * @return LengthAwarePaginator<int, FlightOffer>
     */
    private function paginateOffers(Collection $offers): LengthAwarePaginator
    {
        $page = $this->getPage();

        return new LengthAwarePaginator(
            items: $offers->forPage($page, $this->perPage)->values(),
            total: $offers->count(),
            perPage: $this->perPage,
            currentPage: $page,
            options: [
                'path' => Paginator::resolveCurrentPath(),
                'pageName' => 'page',
            ],
        );
    }

    public static function cacheKey(string $origin, string $destination, string $depart, bool $noLowcost): string
    {
        $month = CarbonImmutable::parse($depart)->format('Y-m');

        return "flights:one-way:{$origin}:{$destination}:{$month}:".($noLowcost ? '1' : '0');
    }

    private function clearActiveSearch(): void
    {
        $this->origin = null;
        $this->destination = null;
        $this->depart = null;
    }

    private function logApiFailure(string $origin, string $destination, string $depart, RuntimeException $exception): void
    {
        Log::warning('Error cercant vols a Travelpayouts', [
            'origin' => $origin,
            'destination' => $destination,
            'depart' => $depart,
            'message' => $exception->getMessage(),
            'cause' => $exception->getPrevious()?->getMessage(),
        ]);
    }
}
