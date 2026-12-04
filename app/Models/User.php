<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    // 'role' & 'is_active' SENGAJA tidak fillable (anti mass-assignment / privilege escalation)
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function hasRole(Role|string ...$roles): bool
    {
        foreach ($roles as $r) {
            if ($this->role === ($r instanceof Role ? $r : Role::tryFrom($r))) {
                return true;
            }
        }

        return false;
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->role->permissions(), true);
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function technician(): HasOne
    {
        return $this->hasOne(Technician::class);
    }

    /** Menimpa relasi bawaan trait Notifiable: memakai tabel notifications sesuai rancangan. */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class)->latest('created_at');
    }

    public function unreadNotificationsCount(): int
    {
        return $this->notifications()->whereNull('read_at')->count();
    }
}
