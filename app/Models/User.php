<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmailContract
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, MustVerifyEmailTrait;

    protected $fillable = ['role_id', 'name', 'email', 'phone', 'profile_photo_path', 'password', 'is_active'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array { return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean']; }
    public function role(): BelongsTo { return $this->belongsTo(Role::class); }
    public function doctor(): HasOne { return $this->hasOne(Doctor::class); }
    public function hasRole(string|array $roles): bool
    {
        $role = $this->role?->name;
        return $role !== null && in_array($role, (array) $roles, true);
    }
    public function canAccess(string $permission): bool
    {
        return $this->hasRole('super_admin') || $this->role?->permissions()->where('name', $permission)->exists() === true;
    }
    public function loginActivities(): HasMany { return $this->hasMany(LoginActivity::class); }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\VerifyEmailNotification());
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }
}
