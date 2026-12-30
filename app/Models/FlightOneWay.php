<?php

namespace App\Models;

use Database\Factories\FlightOneWayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'flight_search_one_way_id',
    'class',
    'value',
    'trip_duration',
    'departure_at',
    'ticket_link',
])]
class FlightOneWay extends Model
{
    /** @use HasFactory<FlightOneWayFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'trip_duration' => 'integer',
            'departure_at' => 'datetime',
        ];
    }

    /**
     * Get the search that owns this flight.
     *
     * @return BelongsTo<FlightSearchOneWay, $this>
     */
    public function search(): BelongsTo
    {
        return $this->belongsTo(FlightSearchOneWay::class, 'flight_search_one_way_id');
    }
}
