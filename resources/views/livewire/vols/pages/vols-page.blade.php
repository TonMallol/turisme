<div class="container-fluid py-4 px-3 px-lg-4">
    <div class="row g-4">
        <aside class="col-12 col-lg-4 col-xl-3">
            <div class="card shadow-sm">
                <div class="card-header bg-body fw-semibold">
                    <h1 class="h5 mb-0">{{ __('flights.page_title') }}</h1>
                </div>
                <div class="card-body">
                    <form wire:submit="search" novalidate>
                        <div class="mb-3 position-relative">
                            <label for="originQuery" class="form-label">{{ __('flights.origin_label') }}</label>
                            <input
                                id="originQuery"
                                type="text"
                                class="form-control @error('origin') is-invalid @enderror"
                                placeholder="{{ __('flights.origin_placeholder') }}"
                                autocomplete="off"
                                wire:model.live.debounce.300ms="originQuery"
                            >
                            @error('origin')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            @if ($this->originSuggestions->isNotEmpty())
                                <div class="list-group position-absolute w-100 shadow-sm mt-1 z-3">
                                    @foreach ($this->originSuggestions as $city)
                                        <button
                                            wire:key="origin-suggestion-{{ $city->id }}"
                                            type="button"
                                            class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                                            wire:click="selectOrigin('{{ $city->code }}')"
                                        >
                                            <span>{{ $city->name }}</span>
                                            <span class="badge text-bg-secondary">{{ $city->code }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="mb-3 position-relative">
                            <label for="destinationQuery" class="form-label">{{ __('flights.destination_label') }}</label>
                            <input
                                id="destinationQuery"
                                type="text"
                                class="form-control @error('destination') is-invalid @enderror"
                                placeholder="{{ __('flights.destination_placeholder') }}"
                                autocomplete="off"
                                wire:model.live.debounce.300ms="destinationQuery"
                            >
                            @error('destination')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            @if ($this->destinationSuggestions->isNotEmpty())
                                <div class="list-group position-absolute w-100 shadow-sm mt-1 z-3">
                                    @foreach ($this->destinationSuggestions as $city)
                                        <button
                                            wire:key="destination-suggestion-{{ $city->id }}"
                                            type="button"
                                            class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                                            wire:click="selectDestination('{{ $city->code }}')"
                                        >
                                            <span>{{ $city->name }}</span>
                                            <span class="badge text-bg-secondary">{{ $city->code }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label for="departDate" class="form-label">{{ __('flights.depart_label') }}</label>
                            <input
                                id="departDate"
                                type="date"
                                min="{{ now()->toDateString() }}"
                                class="form-control @error('depart') is-invalid @enderror"
                                wire:model="depart"
                            >
                            @error('depart')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-check form-switch mb-4">
                            <input
                                id="noLowcost"
                                type="checkbox"
                                class="form-check-input"
                                role="switch"
                                wire:model="noLowcost"
                            >
                            <label class="form-check-label" for="noLowcost">
                                {{ __('flights.no_lowcost_label') }}
                            </label>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="search">
                                <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true" wire:loading wire:target="search"></span>
                                {{ __('flights.search_button') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </aside>

        <section class="col-12 col-lg-8 col-xl-9" aria-label="{{ __('flights.results_section_label') }}">
            <div class="card shadow-sm mb-3">
                <div class="card-body py-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-sm">
                            <livewire:vols.filters.search-filter />
                        </div>
                        <div class="col-auto">
                            <livewire:vols.filters.per-page-filter />
                        </div>
                        <div class="col-auto">
                            <button
                                type="button"
                                class="btn btn-outline-danger"
                                wire:click="resetFilters"
                                aria-label="{{ __('flights.reset_filters_aria') }}"
                            >
                                {{ __('flights.reset_filters') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <livewire:vols.lists.flights-list />
        </section>
    </div>
</div>
