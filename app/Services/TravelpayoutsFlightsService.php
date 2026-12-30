<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TravelpayoutsFlightsService
{
    private const string QUERY = <<<'GQL'
        query PricesOneWay(
            $origin: String!
            $destination: String!
            $departMonths: [Date!]
            $limit: Int!
            $noLowcost: Boolean!
        ) {
            prices_one_way(
                params: {
                    origin: $origin
                    destination: $destination
                    depart_months: $departMonths
                    no_lowcost: $noLowcost
                }
                paging: {
                    limit: $limit
                    offset: 0
                }
                sorting: VALUE_ASC
                currency: "EUR"
            ) {
                departure_at
                value
                trip_duration
                ticket_link
            }
        }
        GQL;

    /**
     * Fetch one-way flight prices from Travelpayouts GraphQL API.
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
    public function searchOneWay(
        string $origin,
        string $destination,
        string $departDate,
        int $limit = 30,
        bool $noLowcost = true,
    ): array {
        $token = (string) config('services.travelpayouts.token');
        $endpoint = (string) config('services.travelpayouts.endpoint');

        if ($token === '') {
            throw new RuntimeException('Falta configurar la clau TRAVELPAYOUTS_API_TOKEN a l\'entorn.');
        }

        if ($endpoint === '') {
            throw new RuntimeException('Falta configurar l\'endpoint de Travelpayouts.');
        }

        $departMonth = Carbon::parse($departDate)->startOfMonth()->toDateString();

        try {
            $response = Http::connectTimeout(5)
                ->timeout(15)
                ->withHeaders([
                    'X-Access-Token' => $token,
                ])
                ->acceptJson()
                ->asJson()
                ->post($endpoint, [
                    'query' => self::QUERY,
                    'variables' => [
                        'origin' => strtoupper(trim($origin)),
                        'destination' => strtoupper(trim($destination)),
                        'departMonths' => [$departMonth],
                        'limit' => max(1, min(30, $limit)),
                        'noLowcost' => $noLowcost,
                    ],
                ])
                ->throw();
        } catch (ConnectionException $exception) {
            throw new RuntimeException('No s\'ha pogut connectar amb el servei de vols.', previous: $exception);
        } catch (RequestException $exception) {
            $status = $exception->response->status();

            if (in_array($status, [401, 403], true)) {
                throw new RuntimeException(
                    "La clau API de Travelpayouts no és vàlida o no té permisos (HTTP {$status}). Revisa TRAVELPAYOUTS_API_TOKEN al fitxer .env.",
                    previous: $exception,
                );
            }

            if ($status === 429) {
                throw new RuntimeException(
                    'S\'ha superat el límit de peticions del servei de vols. Torna-ho a provar més tard.',
                    previous: $exception,
                );
            }

            throw new RuntimeException(
                "El servei de vols ha retornat un error (HTTP {$status}).",
                previous: $exception,
            );
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new RuntimeException('La resposta del servei de vols no és vàlida.');
        }

        if (! empty($payload['errors'])) {
            throw new RuntimeException('El servei de vols ha retornat un error en la consulta.');
        }

        $rawFlights = data_get($payload, 'data.prices_one_way', []);

        if (! is_array($rawFlights)) {
            return [];
        }

        $flights = [];

        foreach ($rawFlights as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (! isset($item['value'], $item['departure_at'], $item['ticket_link'])) {
                continue;
            }

            $flights[] = [
                'class' => isset($item['class']) && in_array($item['class'], ['Y', 'C', 'F', 'W'], true)
                    ? $item['class']
                    : null,
                'value' => (float) $item['value'],
                'trip_duration' => isset($item['trip_duration']) && is_numeric($item['trip_duration'])
                    ? (int) $item['trip_duration']
                    : null,
                'departure_at' => Carbon::parse((string) $item['departure_at'])->toDateTimeString(),
                'ticket_link' => $this->normalizeTicketLink((string) $item['ticket_link']),
            ];
        }

        return $flights;
    }

    /**
     * Ensure ticket links use a safe HTTP(S) URL.
     */
    private function normalizeTicketLink(string $ticketLink): string
    {
        $trimmed = trim($ticketLink);

        if ($trimmed === '') {
            return '';
        }

        if (str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, 'http://')) {
            return $trimmed;
        }

        if (str_starts_with($trimmed, '/search/')) {
            return 'https://www.aviasales.com'.$trimmed;
        }

        if (str_starts_with($trimmed, '/')) {
            return 'https://www.aviasales.com/search'.$trimmed;
        }

        return '';
    }
}
