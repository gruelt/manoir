<?php

namespace App\Models;

use App\Game\GameConfig;
use App\Game\GameState;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Une partie. L'état complet et autoritaire est dans `state` (JSON) ; il ne quitte
 * jamais le serveur tel quel (voir App\Game\Projection\Projector).
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property bool $active
 * @property string $join_code
 * @property string $status
 * @property int $map_id
 * @property int|null $killer_character_id
 * @property int $host_user_id
 * @property string $seed
 * @property array<string, mixed>|null $state
 * @property int $version
 * @property array<string, mixed>|null $config
 * @property int|null $turn_timer_seconds
 * @property Carbon|null $turn_deadline_at
 * @property string|null $winner_side
 * @property string|null $win_reason
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Game extends Model
{
    use HasFactory;

    public const LOBBY = 'lobby';

    public const PLAYING = 'playing';

    public const FINISHED = 'finished';

    /** Durées proposées dans le lobby (secondes) ; null = sans minuteur. */
    public const TIMER_CHOICES = [null, 60, 90, 120, 180];

    public const SURVIVOR_SLOTS = ['S1', 'S2', 'S3'];

    protected $fillable = [
        'name',
        'description',
        'active',
        'join_code',
        'status',
        'map_id',
        'killer_character_id',
        'host_user_id',
        'seed',
        'state',
        'version',
        'config',
        'turn_timer_seconds',
        'turn_deadline_at',
        'winner_side',
        'win_reason',
        'started_at',
        'finished_at',
    ];

    /** Jamais sérialisé par accident (toArray/JSON). */
    protected $hidden = ['state', 'seed'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'state' => 'array',
            'config' => 'array',
            'version' => 'integer',
            'turn_timer_seconds' => 'integer',
            'turn_deadline_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Retire les rôles scopés à la partie (la FK n'existe pas sous SQLite).
        static::deleting(function (Game $game) {
            RoleUser::query()->where('game_id', $game->id)->delete();
        });
    }

    /** @return BelongsTo<Map, $this> */
    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class);
    }

    /** @return BelongsTo<KillerCharacter, $this> */
    public function killerCharacter(): BelongsTo
    {
        return $this->belongsTo(KillerCharacter::class);
    }

    /** @return BelongsTo<User, $this> */
    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }

    /** @return HasMany<GamePlayer, $this> */
    public function players(): HasMany
    {
        return $this->hasMany(GamePlayer::class);
    }

    /** @return HasMany<GameEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(GameEvent::class);
    }

    public function gameState(): ?GameState
    {
        return $this->state === null ? null : GameState::fromArray($this->state);
    }

    public function gameConfig(): GameConfig
    {
        return $this->config ? GameConfig::fromArray($this->config) : new GameConfig;
    }

    public function playerFor(User $user): ?GamePlayer
    {
        return $this->players->firstWhere('user_id', $user->id);
    }
}
