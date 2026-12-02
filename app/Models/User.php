<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\Searchable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use BelongsToClient, HasApiTokens, HasFactory, HasRoles, LogsActivity, Notifiable, Searchable, SoftDeletes;

    protected $fillable = ['name', 'email', 'phone', 'avatar', 'locale', 'is_active', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected array $searchable = ['name', 'email', 'phone'];

    protected array $sortable = ['id', 'name', 'email', 'created_at'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * All roles of this user, without Spatie's "current team" filter.
     *
     * A user belongs to exactly one client and only ever receives roles of that
     * client (see syncClientRoles()), so the team filter adds nothing. Dropping
     * it lets a super user see the roles of users in other clients.
     */
    public function roles(): BelongsToMany
    {
        return $this->morphToMany(
            config('permission.models.role'),
            'model',
            config('permission.table_names.model_has_roles'),
            config('permission.column_names.model_morph_key'),
            app(PermissionRegistrar::class)->pivotRole,
        )->withPivot(config('permission.column_names.team_foreign_key'));
    }

    /**
     * Replace this user's roles with roles of the user's own client.
     *
     * @param  string|array<int, string>  $roles  Role names inside the user's client
     */
    public function syncClientRoles(string|array $roles): static
    {
        with_permissions_team($this->client_id, function () use ($roles) {
            $this->unsetRelation('roles');
            $this->syncRoles($roles);
        });

        return $this;
    }

    /** True when this user belongs to the super client. */
    public function belongsToSuperClient(): bool
    {
        return (bool) $this->client?->is_super;
    }

    /** True when both the user and their client are allowed to sign in. */
    public function canSignIn(): bool
    {
        return $this->is_active && (bool) $this->client?->is_active;
    }

    public function getAvatarUrlAttribute(): string
    {
        // built from the current request's host (not APP_URL), like Client::logo_url
        return $this->avatar
            ? asset('storage/'.$this->avatar)
            : 'https://ui-avatars.com/api/?background=0D8ABC&color=fff&name='.urlencode($this->name);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'phone', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('user');
    }
}
