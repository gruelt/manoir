<?php

namespace App\Http\Resources;

use App\Models\RoleUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RoleUser
 */
class RoleUserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'role_id' => $this->role_id,
            'game_id' => $this->game_id,
            'global' => $this->game_id === null,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'role' => RoleResource::make($this->whenLoaded('role')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
