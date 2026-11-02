<?php

namespace App\Http\Resources;

use App\Models\LocationLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LocationLink
 */
class LocationLinkResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'map_id' => $this->map_id,
            'from_location_id' => $this->from_location_id,
            'to_location_id' => $this->to_location_id,
            'type' => $this->type,
            'map' => $this->whenLoaded('map', fn () => ['id' => $this->map->id, 'code' => $this->map->code]),
            'from' => $this->whenLoaded('from', fn () => ['id' => $this->from->id, 'code' => $this->from->code, 'name' => $this->from->name]),
            'to' => $this->whenLoaded('to', fn () => ['id' => $this->to->id, 'code' => $this->to->code, 'name' => $this->to->name]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
