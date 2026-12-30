<?php

namespace App\Livewire\Vols\Pages;

use App\Livewire\Vols\Lists\FlightsList;
use App\Models\City;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Cercador de vols')]
class VolsPage extends Component
{
    public string $origin = '';

    public string $originQuery = '';

    public bool $showOriginSuggestions = false;

    public string $destination = '';

    public string $destinationQuery = '';

    public bool $showDestinationSuggestions = false;

    public string $depart = '';

    public bool $noLowcost = true;

    public function updatedOriginQuery(): void
    {
        $this->origin = '';
        $this->showOriginSuggestions = mb_strlen(trim($this->originQuery)) >= 2;
    }

    public function updatedDestinationQuery(): void
    {
        $this->destination = '';
        $this->showDestinationSuggestions = mb_strlen(trim($this->destinationQuery)) >= 2;
    }

    public function selectOrigin(string $code): void
    {
        $city = City::query()
            ->where('has_flightable_airport', true)
            ->where('code', strtoupper(trim($code)))
            ->first();

        if (! $city) {
            return;
        }

        $this->origin = $city->code;
        $this->originQuery = "{$city->name} ({$city->code})";
        $this->showOriginSuggestions = false;
        $this->resetValidation('origin');
    }

    public function selectDestination(string $code): void
    {
        $city = City::query()
            ->where('has_flightable_airport', true)
            ->where('code', strtoupper(trim($code)))
            ->first();

        if (! $city) {
            return;
        }

        $this->destination = $city->code;
        $this->destinationQuery = "{$city->name} ({$city->code})";
        $this->showDestinationSuggestions = false;
        $this->resetValidation('destination');
    }

    public function search(): void
    {
        $this->origin = $this->resolveCityCode($this->origin, $this->originQuery);
        $this->destination = $this->resolveCityCode($this->destination, $this->destinationQuery);

        $validated = $this->validate([
            'origin' => ['required', 'string', 'max:4', 'exists:cities,code'],
            'destination' => ['required', 'string', 'max:4', 'exists:cities,code', 'different:origin'],
            'depart' => ['required', 'date', 'after_or_equal:today'],
            'noLowcost' => ['boolean'],
        ], [
            'origin.required' => 'Selecciona una ciutat d\'origen.',
            'origin.exists' => 'La ciutat d\'origen no és vàlida.',
            'destination.required' => 'Selecciona una ciutat de destí.',
            'destination.exists' => 'La ciutat de destí no és vàlida.',
            'destination.different' => 'La ciutat de destí ha de ser diferent de l\'origen.',
            'depart.required' => 'Indica una data de sortida.',
            'depart.date' => 'La data de sortida no és vàlida.',
            'depart.after_or_equal' => 'La data de sortida no pot ser anterior a avui.',
        ]);

        $this->showOriginSuggestions = false;
        $this->showDestinationSuggestions = false;

        $this->dispatch(
            'flights-search',
            origin: $validated['origin'],
            destination: $validated['destination'],
            depart: $validated['depart'],
            noLowcost: (bool) $validated['noLowcost'],
        )->to(FlightsList::class);
    }

    public function resetFilters(): void
    {
        $this->dispatch('reset-filters')->to(FlightsList::class);
    }

    /**
     * @return Collection<int, City>
     */
    #[Computed]
    public function originSuggestions(): Collection
    {
        if (! $this->showOriginSuggestions) {
            return new Collection;
        }

        return $this->citySuggestions($this->originQuery);
    }

    /**
     * @return Collection<int, City>
     */
    #[Computed]
    public function destinationSuggestions(): Collection
    {
        if (! $this->showDestinationSuggestions) {
            return new Collection;
        }

        return $this->citySuggestions($this->destinationQuery);
    }

    public function render(): View
    {
        return view('livewire.vols.pages.vols-page');
    }

    /**
     * @return Collection<int, City>
     */
    private function citySuggestions(string $query): Collection
    {
        $term = trim($query);

        if (mb_strlen($term) < 2) {
            return new Collection;
        }

        $escaped = addcslashes($term, '%_\\');
        $upperCode = strtoupper($escaped);

        return City::query()
            ->where('has_flightable_airport', true)
            ->where(function ($builder) use ($escaped, $upperCode): void {
                $builder->where('name', 'like', "%{$escaped}%")
                    ->orWhere('code', 'like', "{$upperCode}%");
            })
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'code', 'name', 'country_code']);
    }

    private function resolveCityCode(string $selectedCode, string $query): string
    {
        if ($selectedCode !== '') {
            return strtoupper(trim($selectedCode));
        }

        $candidate = strtoupper(trim($query));

        if ($candidate !== '' && mb_strlen($candidate) <= 4) {
            return $candidate;
        }

        return '';
    }
}
