<?php

namespace App\Models;

use App\Support\BrandPalette;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A company/organization (tenant) that owns users, roles and activity.
 * Exactly one client is the "super client" whose users can monitor all clients.
 */
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'name', 'contact_person', 'email', 'phone', 'website', 'address',
        'logo', 'primary_color', 'timezone', 'is_active',
    ];

    protected $attributes = [
        'primary_color' => BrandPalette::DEFAULT_COLOR,
        'timezone' => 'Asia/Dhaka',
        'is_super' => false,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_super' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    /** The single super client, if it has been created. */
    public static function super(): ?self
    {
        return static::query()->where('is_super', true)->first();
    }

    /**
     * Built from the current request's host (not APP_URL), so the logo still
     * loads when the site is opened on another address, e.g. a Laragon .test domain.
     */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('storage/'.$this->logo) : null;
    }

    public function brandCssVariables(): string
    {
        return BrandPalette::cssVariables($this->primary_color);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'phone', 'primary_color', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('client');
    }
}
