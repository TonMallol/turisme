<?php

namespace App\Data;

use Carbon\CarbonImmutable;

readonly class FlightOffer
{
    public function __construct(
        public string $id,
        public string $origin,
        public string $destination,
        public ?string $class,
        public float $value,
        public ?int $tripDuration,
        public CarbonImmutable $departureAt,
        public string $ticketLink,
    ) {}

    /**
     * Build a FlightOffer DTO from a normalized flight array.
     *
     * @param  array{
     *     class: string|null,
     *     value: float,
     *     trip_duration: int|null,
     *     departure_at: string,
     *     ticket_link: string,
     * }  $data
     */
    public static function fromArray(string $origin, string $destination, array $data): self
    {
        $ticketLink = $data['ticket_link'];
        $departureAt = CarbonImmutable::parse($data['departure_at']);
        $value = (float) $data['value'];

        $id = substr(hash('sha256', implode('|', [
            $origin,
            $destination,
            $departureAt->toIso8601String(),
            number_format($value, 2, '.', ''),
            $ticketLink,
        ])), 0, 16);

        return new self(
            id: $id,
            origin: $origin,
            destination: $destination,
            class: $data['class'],
            value: $value,
            tripDuration: $data['trip_duration'],
            departureAt: $departureAt,
            ticketLink: $ticketLink,
        );
    }
}
