<?php

namespace App\Http\Resources;

use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Location
 */
class LocationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'map_id' => $this->map_id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'zone' => $this->zone,
            'is_item_location' => $this->is_item_location,
            'is_radio' => $this->is_radio,
            'exit_type' => $this->exit_type,
            'x' => $this->x,
            'y' => $this->y,
            'active' => $this->active,
            'map' => $this->whenLoaded('map', fn () => ['id' => $this->map->id, 'name' => $this->map->name, 'code' => $this->map->code]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
