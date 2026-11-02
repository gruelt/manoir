<?php

namespace App\Models;

use App\Game\Actor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Participation d'un utilisateur à une partie : son camp et, côté Survivants,
 * les personnages qu'il contrôle. Table de jonction : pas de name/description/active.
 *
 * @property int $id
 * @property int $game_id
 * @property int $user_id
 * @property string|null $side
 * @property list<string>|null $survivor_slots
 * @property array<string, string>|null $characters
 * @property bool $ready
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class GamePlayer extends Model
{
    use HasFactory;

    protected $fillable = [
        'game_id',
        'user_id',
        'side',
        'survivor_slots',
        'characters',
        'ready',
    ];

    protected function casts(): array
    {
        return [
            'survivor_slots' => 'array',
            'characters' => 'array',
            'ready' => 'boolean',
        ];
    }

    /** @return BelongsTo<Game, $this> */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Acteur du moteur de règles correspondant à ce joueur. */
    public function actor(): ?Actor
    {
        return match ($this->side) {
            Actor::KILLER => Actor::killer(),
            Actor::SURVIVORS => Actor::survivors($this->survivor_slots ?? []),
            default => null,
        };
    }
}
