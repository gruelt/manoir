<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Liaison (non orientée) entre deux lieux d'un même plateau.
 * Table de jonction : pas de name/description/active.
 *
 * @property int $id
 * @property int $map_id
 * @property int $from_location_id
 * @property int $to_location_id
 * @property string $type
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class LocationLink extends Model
{
    use HasFactory;

    /** open = passage libre, door = porte (bloquable), secret_1 / secret_2 = passages secrets appariés */
    public const TYPES = ['open', 'door', 'secret_1', 'secret_2'];

    protected $fillable = [
        'map_id',
        'from_location_id',
        'to_location_id',
        'type',
    ];

    protected static function booted(): void
    {
        // Normalisation : from < to, pour qu'une liaison n'existe qu'une fois.
        static::saving(function (LocationLink $link) {
            if ($link->from_location_id > $link->to_location_id) {
                [$link->from_location_id, $link->to_location_id] = [$link->to_location_id, $link->from_location_id];
            }
        });
    }

    /** @return BelongsTo<Map, $this> */
    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class);
    }

    /** @return BelongsTo<Location, $this> */
    public function from(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    /** @return BelongsTo<Location, $this> */
    public function to(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }
}
