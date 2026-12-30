<?php

namespace App\Livewire\Vols\Filters;

use App\Livewire\Vols\Lists\FlightsList;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class PerPageFilter extends Component
{
    public int $perPage = FlightsList::DEFAULT_PER_PAGE;

    public function updatedPerPage(int $value): void
    {
        if (! in_array($value, FlightsList::ALLOWED_PER_PAGE, true)) {
            $this->perPage = FlightsList::DEFAULT_PER_PAGE;
        }

        $this->dispatch('filters-updated', filters: ['perPage' => $this->perPage])
            ->to(FlightsList::class);
    }

    #[On('flights-filters-reset')]
    public function resetFilter(): void
    {
        $this->perPage = FlightsList::DEFAULT_PER_PAGE;
    }

    public function render(): View
    {
        return view('livewire.vols.filters.per-page-filter', [
            'options' => FlightsList::ALLOWED_PER_PAGE,
        ]);
    }
}
