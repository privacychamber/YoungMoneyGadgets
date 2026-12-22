<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'is_staff', 'mfa_enabled', 'mfa_secret', 'is_active', 'is_demo',
    ];

    protected $hidden = ['password', 'remember_token', 'mfa_secret'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_staff' => 'boolean',
            'mfa_enabled' => 'boolean',
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if (!$this->is_staff || !$this->is_active) {
            return false;
        }
        $roles = $this->roles()->with('permissions')->get();
        if ($roles->contains('slug', 'owner')) {
            return true;
        }
        foreach ($roles as $role) {
            if ($role->permissions->contains('slug', $permissionSlug)) {
                return true;
            }
        }
        return false;
    }

    public function primaryRoleSlug(): string
    {
        return $this->roles->first()?->slug ?? ($this->is_staff ? 'support' : 'customer');
    }
}
