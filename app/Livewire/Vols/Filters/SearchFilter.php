<?php

namespace App\Livewire\Vols\Filters;

use App\Livewire\Vols\Lists\FlightsList;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class SearchFilter extends Component
{
    public string $search = '';

    public function updatedSearch(string $value): void
    {
        $this->dispatch('filters-updated', filters: ['search' => trim($value)])
            ->to(FlightsList::class);
    }

    #[On('flights-filters-reset')]
    public function resetFilter(): void
    {
        $this->search = '';
    }

    public function render(): View
    {
        return view('livewire.vols.filters.search-filter');
    }
}
