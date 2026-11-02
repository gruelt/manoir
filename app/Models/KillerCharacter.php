<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property bool $active
 * @property string $code
 * @property int $base_strength
 * @property int|null $stealth_steps
 * @property array<int, array{level: int, description: string}>|null $levels
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class KillerCharacter extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'active',
        'code',
        'base_strength',
        'stealth_steps',
        'levels',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'base_strength' => 'integer',
            'stealth_steps' => 'integer',
            'levels' => 'array',
        ];
    }

    /** @return HasMany<Card, $this> */
    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }
}
