<?php

namespace App\Models;

use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property bool $active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    /** Rôles connus de l'application (créés par RoleSeeder). */
    public const ADMIN = 'admin';

    public const CONTENT_MANAGE = 'content.manage';

    public const GAME_VIEW = 'game.view';

    public const GAME_PLAY = 'game.play';

    public const GAME_MANAGE = 'game.manage';

    protected $fillable = [
        'name',
        'description',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    /** @return HasMany<RoleUser, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(RoleUser::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(RoleUser::class)
            ->withPivot(['id', 'game_id'])
            ->withTimestamps();
    }
}
