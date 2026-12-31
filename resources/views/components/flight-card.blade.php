@props(['flight'])

@php
    $durationLabel = null;

    if ($flight->tripDuration !== null && $flight->tripDuration > 0) {
        $hours = intdiv($flight->tripDuration, 60);
        $minutes = $flight->tripDuration % 60;
        $durationLabel = $hours > 0 ? "{$hours}h {$minutes}m" : "{$minutes}m";
    }

    $hasSafeTicketLink = str_starts_with($flight->ticketLink, 'https://')
        || str_starts_with($flight->ticketLink, 'http://');
@endphp

<article class="card h-100 shadow-sm">
    <div class="card-header bg-body d-flex justify-content-between align-items-center">
        <span class="fw-semibold">
            {{ $flight->origin }} → {{ $flight->destination }}
        </span>
        @if ($flight->class !== null)
            <span class="badge text-bg-secondary">
                {{ __('flights.class_labels.'.$flight->class) }}
            </span>
        @endif
    </div>

    <ul class="list-group list-group-flush flex-grow-1">
        <li class="list-group-item d-flex justify-content-between gap-2">
            <span class="text-body-secondary">{{ __('flights.departure') }}</span>
            <span class="fw-medium text-end">{{ $flight->departureAt->format('d/m/Y H:i') }}</span>
        </li>

        @if ($durationLabel !== null)
            <li class="list-group-item d-flex justify-content-between gap-2">
                <span class="text-body-secondary">{{ __('flights.duration') }}</span>
                <span class="fw-medium text-end">{{ $durationLabel }}</span>
            </li>
        @endif

        <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
            <span class="text-body-secondary">{{ __('flights.price') }}</span>
            <span class="fs-5 fw-bold text-primary text-end">
                {{ number_format($flight->value, 2, ',', '.') }} €
            </span>
        </li>
    </ul>

    @if ($hasSafeTicketLink)
        <div class="card-footer bg-body border-top-0 pt-0 pb-3 px-3 d-grid">
            <a
                href="{{ $flight->ticketLink }}"
                target="_blank"
                rel="noopener noreferrer"
                class="btn btn-outline-primary btn-sm"
            >
                {{ __('flights.view_ticket') }}
            </a>
        </div>
    @endif
</article>
