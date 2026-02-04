<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasTenants
{
    use Notifiable, HasRoles;

    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'password',
        'is_super_admin',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'email_verified_at' => 'datetime',
        'is_super_admin' => 'boolean',
    ];

    /* ================= Relations ================= */

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /* ================= Filament ================= */

    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $panel->getId() === 'app'
            && $this->tenant?->isActive();
    }

    public function getTenants(Panel $panel): Collection
    {
        if ($this->isSuperAdmin()) {
            return Tenant::all();
        }

        return $this->tenant
            ? collect([$this->tenant])
            : collect();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $this->isSuperAdmin()
            || ($this->tenant_id === $tenant->id && $tenant->isActive());
    }

    /* ================= Helpers ================= */

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    /* ================= Shield (Teams) ================= */

    public function getTeamIdAttribute(): ?int
    {
        return $this->tenant_id;
    }

    public function getStoredPermissionTeamId(): mixed
    {
        return $this->isSuperAdmin()
            ? null
            : $this->tenant_id;
    }
}
