<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Journal append-only des événements d'une partie (rejeu, historique, débogage).
 * Table technique : pas de name/description/active.
 *
 * @property int $id
 * @property int $game_id
 * @property int $sequence
 * @property int $version
 * @property string $type
 * @property string $visibility
 * @property int|null $actor_user_id
 * @property array<string, mixed> $payload
 * @property Carbon|null $created_at
 */
class GameEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'game_id',
        'sequence',
        'version',
        'type',
        'visibility',
        'actor_user_id',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'sequence' => 'integer',
            'version' => 'integer',
        ];
    }

    /** @return BelongsTo<Game, $this> */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /** Événements visibles par un camp (spectateur/admin : tous). */
    public function scopeVisibleTo($query, ?string $side)
    {
        return $side === null ? $query : $query->whereIn('visibility', ['public', $side]);
    }
}
