<?php

namespace App\Models;

use App\Models\Concerns\HasCreatedAtLabel;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Role extends Model
{
    use HasCreatedAtLabel;

    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * Papel dado a quem se cadastra sozinho (tela de registro e API).
     */
    public const DEFAULT_NAME = 'client';

    protected $table = 'roles';

    protected $fillable = [
        'name',
        'label',
    ];

    protected $appends = ['created_at_label'];

    /**
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Id of the default role (null if it is not in the database yet).
     */
    public static function defaultId(): ?int
    {
        return static::where('name', self::DEFAULT_NAME)->value('id');
    }

    /**
     * @param  Builder<self>  $builder
     */
    public function scopeFilterByName(Builder $builder, ?string $name): void
    {
        $builder->when(
            $name,
            fn (Builder $builder) => $builder->where('name', 'like', "%$name%")
        );
    }

    /**
     * @param  Builder<self>  $builder
     */
    public function scopeFilterByLabel(Builder $builder, ?string $label): void
    {
        $builder->when(
            $label,
            fn (Builder $builder) => $builder->where('label', 'like', "%$label%")
        );
    }
}
