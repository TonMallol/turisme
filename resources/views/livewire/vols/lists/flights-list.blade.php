<div>
    @if ($errorMessage !== null)
        <div class="alert alert-danger" role="alert">
            {{ $errorMessage }}
        </div>
    @endif

    @if ($activeSearch !== null && $flights !== null)
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
            <h2 class="h6 mb-0 text-body-secondary">
                {{ __('flights.results_heading') }}
                <span class="fw-semibold text-body">{{ $activeSearch['origin'] }}</span>
                →
                <span class="fw-semibold text-body">{{ $activeSearch['destination'] }}</span>
                ({{ $activeSearch['depart']->format('d/m/Y') }})
            </h2>
            <span class="badge text-bg-light border">
                {{ trans_choice('flights.flight_count', $flights->total(), ['count' => $flights->total()]) }}
            </span>
        </div>

        @if ($flights->isNotEmpty())
            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3">
                @foreach ($flights as $flight)
                    <div wire:key="flight-{{ $flight->id }}" class="col">
                        <x-flight-card :flight="$flight" />
                    </div>
                @endforeach
            </div>

            @if ($flights->hasPages())
                <div class="mt-4 d-flex justify-content-center">
                    {{ $flights->links() }}
                </div>
            @endif
        @else
            <div class="alert alert-warning" role="alert">
                {{ __('flights.empty_filtered') }}
            </div>
        @endif
    @elseif ($errorMessage === null)
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <h2 class="h5 mb-2">{{ __('flights.empty_initial_title') }}</h2>
                <p class="text-body-secondary mb-0">
                    {{ __('flights.empty_initial_text') }}
                </p>
            </div>
        </div>
    @endif
</div>
