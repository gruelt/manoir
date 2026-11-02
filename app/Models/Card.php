<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Carte : compétence du Tueur (deck skill) ou objet (decks search / discover).
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property bool $active
 * @property string $code
 * @property string $deck
 * @property string|null $speed
 * @property int $cost
 * @property bool $noisy
 * @property bool $permanent
 * @property int|null $unlock_level
 * @property string|null $effect_code
 * @property array<string, mixed>|null $params
 * @property int $copies
 * @property int|null $killer_character_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Card extends Model
{
    use HasFactory;

    public const DECKS = ['skill', 'search', 'discover', 'start']; // start = objets de départ des personnages

    public const SPEEDS = ['fast', 'slow', 'special', 'attack'];

    protected $fillable = [
        'name',
        'description',
        'active',
        'code',
        'deck',
        'speed',
        'cost',
        'noisy',
        'permanent',
        'unlock_level',
        'effect_code',
        'params',
        'copies',
        'killer_character_id',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'cost' => 'integer',
            'noisy' => 'boolean',
            'permanent' => 'boolean',
            'unlock_level' => 'integer',
            'params' => 'array',
            'copies' => 'integer',
        ];
    }

    /** @return BelongsTo<KillerCharacter, $this> */
    public function killerCharacter(): BelongsTo
    {
        return $this->belongsTo(KillerCharacter::class);
    }
}
