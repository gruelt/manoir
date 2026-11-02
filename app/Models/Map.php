<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Plateau de jeu (un manoir).
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property bool $active
 * @property string $code
 * @property int $width
 * @property int $height
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Map extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'active',
        'code',
        'width',
        'height',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /** @return HasMany<Location, $this> */
    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    /** @return HasMany<LocationLink, $this> */
    public function links(): HasMany
    {
        return $this->hasMany(LocationLink::class);
    }

    /** @return HasMany<Game, $this> */
    public function games(): HasMany
    {
        return $this->hasMany(Game::class);
    }

    /**
     * Un plateau utilisé par au moins une partie ne doit plus être modifié :
     * le moteur relit le plateau à chaque commande. Il faut le dupliquer.
     */
    public function isLocked(): bool
    {
        return $this->games()->exists();
    }
}
