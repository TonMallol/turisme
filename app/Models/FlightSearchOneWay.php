<?php

namespace App\Models;

use Database\Factories\FlightSearchOneWayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['origin', 'destination', 'depart'])]
class FlightSearchOneWay extends Model
{
    /** @use HasFactory<FlightSearchOneWayFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'depart' => 'date',
        ];
    }

    /**
     * Get the flights found for this search.
     *
     * @return HasMany<FlightOneWay, $this>
     */
    public function flights(): HasMany
    {
        return $this->hasMany(FlightOneWay::class);
    }
}
