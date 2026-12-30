<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class CitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $path = database_path('seeders/data/cities.json');

        $cities = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        $now = now();

        $rows = collect($cities)
            ->map(fn (array $city): array => [
                'code' => trim((string) ($city['code'] ?? '')),
                'name' => trim((string) ($city['name'] ?? '')),
                'country_code' => isset($city['country_code']) && $city['country_code'] !== ''
                    ? trim((string) $city['country_code'])
                    : null,
                'has_flightable_airport' => (bool) ($city['has_flightable_airport'] ?? false),
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->filter(fn (array $row): bool => $row['code'] !== '' && $row['name'] !== '')
            ->sortBy([
                ['name', 'asc'],
                ['code', 'asc'],
            ])
            ->values();

        foreach ($rows->chunk(500) as $chunk) {
            DB::table('cities')->upsert(
                $chunk->all(),
                ['code'],
                ['name', 'country_code', 'has_flightable_airport', 'updated_at'],
            );
        }
    }
}
