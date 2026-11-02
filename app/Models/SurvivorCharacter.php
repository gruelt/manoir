<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property bool $active
 * @property string $code
 * @property string|null $ability_code
 * @property string|null $ability_description
 * @property int|null $inventory_size
 * @property list<string>|null $starting_items
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class SurvivorCharacter extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'active',
        'code',
        'ability_code',
        'ability_description',
        'inventory_size',
        'starting_items',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'inventory_size' => 'integer',
            'starting_items' => 'array',
        ];
    }
}
