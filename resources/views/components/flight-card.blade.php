@props(['flight'])

@php
    $classLabels = [
        'Y' => 'Econòmica',
        'W' => 'Premium',
        'C' => 'Business',
        'F' => 'Primera',
    ];

    $durationLabel = null;

    if ($flight->trip_duration !== null && $flight->trip_duration > 0) {
        $hours = intdiv($flight->trip_duration, 60);
        $minutes = $flight->trip_duration % 60;
        $durationLabel = $hours > 0 ? "{$hours}h {$minutes}m" : "{$minutes}m";
    }

    $hasSafeTicketLink = str_starts_with($flight->ticket_link, 'https://')
        || str_starts_with($flight->ticket_link, 'http://');
@endphp

<article class="card h-100 shadow-sm">
    <div class="card-header bg-body d-flex justify-content-between align-items-center">
        <span class="fw-semibold">
            {{ $flight->search->origin }} → {{ $flight->search->destination }}
        </span>
        @if ($flight->class !== null)
            <span class="badge text-bg-secondary">
                {{ $classLabels[$flight->class] ?? $flight->class }}
            </span>
        @endif
    </div>

    <ul class="list-group list-group-flush flex-grow-1">
        <li class="list-group-item d-flex justify-content-between gap-2">
            <span class="text-body-secondary">Sortida</span>
            <span class="fw-medium text-end">{{ $flight->departure_at->format('d/m/Y H:i') }}</span>
        </li>

        @if ($durationLabel !== null)
            <li class="list-group-item d-flex justify-content-between gap-2">
                <span class="text-body-secondary">Durada</span>
                <span class="fw-medium text-end">{{ $durationLabel }}</span>
            </li>
        @endif

        <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
            <span class="text-body-secondary">Preu</span>
            <span class="fs-5 fw-bold text-primary text-end">
                {{ number_format((float) $flight->value, 2, ',', '.') }} €
            </span>
        </li>
    </ul>

    @if ($hasSafeTicketLink)
        <div class="card-footer bg-body border-top-0 pt-0 pb-3 px-3 d-grid">
            <a
                href="{{ $flight->ticket_link }}"
                target="_blank"
                rel="noopener noreferrer"
                class="btn btn-outline-primary btn-sm"
            >
                Veure bitllet
            </a>
        </div>
    @endif
</article>
