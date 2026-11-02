<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Avis d'un joueur sur une partie terminée.
 *
 * @property int $id
 * @property int $game_id
 * @property int $user_id
 * @property string $side
 * @property int $rating
 * @property string $balance
 * @property string|null $comment
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class GameFeedback extends Model
{
    use HasFactory;

    protected $table = 'game_feedbacks';

    public const BALANCES = ['killer_too_strong', 'balanced', 'survivors_too_strong'];

    protected $fillable = [
        'game_id',
        'user_id',
        'side',
        'rating',
        'balance',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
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
}
