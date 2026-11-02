<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Lieu d'un plateau.
 *
 * @property int $id
 * @property int $map_id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property bool $active
 * @property string $zone
 * @property bool $is_item_location
 * @property bool $is_radio
 * @property string|null $exit_type
 * @property int $x
 * @property int $y
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Location extends Model
{
    use HasFactory;

    public const ZONES = ['red', 'blue', 'green'];

    public const EXIT_TYPES = ['main', 'hidden'];

    protected $fillable = [
        'map_id',
        'code',
        'name',
        'description',
        'active',
        'zone',
        'is_item_location',
        'is_radio',
        'exit_type',
        'x',
        'y',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'is_item_location' => 'boolean',
            'is_radio' => 'boolean',
            'x' => 'integer',
            'y' => 'integer',
        ];
    }

    /** @return BelongsTo<Map, $this> */
    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class);
    }
}
