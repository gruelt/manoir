<?php

namespace Database\Factories;

use App\Models\LocationLink;
use App\Models\Map;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LocationLink>
 */
class LocationLinkFactory extends Factory
{
    protected $model = LocationLink::class;

    public function definition(): array
    {
        return [
            'map_id' => Map::factory(),
            'from_location_id' => fn (array $a) => Location::factory()->create(['map_id' => $a['map_id']])->id,
            'to_location_id' => fn (array $a) => Location::factory()->create(['map_id' => $a['map_id']])->id,
            'type' => 'open',
        ];
    }
}
