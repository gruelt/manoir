<?php

namespace App\Models;

use Database\Factories\RoleUserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * Attribution d'un rôle à un utilisateur, éventuellement scopée à une partie.
 *
 * game_id NULL = rôle global. En cas de conflit, le droit global l'emporte.
 *
 * @property int $id
 * @property int $user_id
 * @property int $role_id
 * @property int|null $game_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class RoleUser extends Pivot
{
    /** @use HasFactory<RoleUserFactory> */
    use HasFactory;

    protected $table = 'role_user';

    public $incrementing = true;

    protected $fillable = [
        'user_id',
        'role_id',
        'game_id',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'role_id' => 'integer',
            'game_id' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function isGlobal(): bool
    {
        return $this->game_id === null;
    }
}
