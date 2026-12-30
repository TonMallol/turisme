<?php

namespace App\Livewire\Vols\Lists;

use App\Models\FlightOneWay;
use App\Models\FlightSearchOneWay;
use App\Services\TravelpayoutsFlightsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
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

    protected string $paginationTheme = 'bootstrap';

    public ?int $searchId = null;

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
            $this->errorMessage = 'Els paràmetres de la cerca no són vàlids.';
            $this->searchId = null;
            $this->hasSearched = true;
            $this->resetPage();

            return;
        }

        $validated = $validator->validated();

        try {
            $results = $flightsService->searchOneWay(
                origin: $validated['origin'],
                destination: $validated['destination'],
                departDate: $validated['depart'],
                limit: 30,
                noLowcost: (bool) $validated['noLowcost'],
            );
        } catch (RuntimeException $exception) {
            $previous = $exception->getPrevious();

            Log::warning('Error cercant vols a Travelpayouts', [
                'origin' => $validated['origin'],
                'destination' => $validated['destination'],
                'depart' => $validated['depart'],
                'message' => $exception->getMessage(),
                'cause' => $previous?->getMessage(),
            ]);

            $this->errorMessage = $exception->getMessage();
            $this->searchId = null;
            $this->hasSearched = true;
            $this->resetPage();

            return;
        }

        $flightSearch = DB::transaction(function () use ($validated, $results): FlightSearchOneWay {
            $searchRecord = FlightSearchOneWay::query()->create([
                'origin' => $validated['origin'],
                'destination' => $validated['destination'],
                'depart' => $validated['depart'],
            ]);

            foreach ($results as $flight) {
                if ($flight['ticket_link'] === '') {
                    continue;
                }

                $searchRecord->flights()->create($flight);
            }

            return $searchRecord;
        });

        $this->searchId = $flightSearch->id;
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

    public function render(): View
    {
        $activeSearch = null;
        $flights = null;

        if ($this->searchId !== null) {
            $activeSearch = FlightSearchOneWay::query()->find($this->searchId);

            if ($activeSearch !== null) {
                $query = FlightOneWay::query()
                    ->with('search')
                    ->whereBelongsTo($activeSearch, 'search');

                if ($this->search !== '') {
                    $escaped = addcslashes($this->search, '%_\\');

                    $query->where(function ($builder) use ($escaped): void {
                        $builder->where('class', 'like', "%{$escaped}%")
                            ->orWhere('ticket_link', 'like', "%{$escaped}%")
                            ->orWhere('departure_at', 'like', "%{$escaped}%")
                            ->orWhere('value', 'like', "%{$escaped}%")
                            ->orWhereHas('search', function ($searchQuery) use ($escaped): void {
                                $searchQuery->where('origin', 'like', "%{$escaped}%")
                                    ->orWhere('destination', 'like', "%{$escaped}%");
                            });
                    });
                }

                $flights = $query
                    ->orderBy('value')
                    ->orderBy('departure_at')
                    ->paginate($this->perPage);
            }
        }

        return view('livewire.vols.lists.flights-list', [
            'activeSearch' => $activeSearch,
            'flights' => $flights,
        ]);
    }
}
