<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'is_active',
        'email_verified',
        'failed_login_attempts',
        'locked_until',
        'last_login_ip',
        'last_login_at',
        'two_factor_secret',
        'two_factor_enabled',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected $casts = [
        'email_verified_at'    => 'datetime',
        'last_login_at'        => 'datetime',
        'locked_until'         => 'datetime',
        'is_active'            => 'boolean',
        'email_verified'       => 'boolean',
        'two_factor_enabled'   => 'boolean',
        'password'             => 'hashed', // Auto-hash password (Laravel 10+)
    ];

    // ======= RELATIONSHIPS =======

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function patient()
    {
        return $this->hasOne(Patient::class);
    }

    public function doctor()
    {
        return $this->hasOne(Doctor::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    // ======= ROLE HELPERS =======

    public function hasRole(string $role): bool
    {
        return $this->role?->name === $role;
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role?->name, $roles);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isDoctor(): bool
    {
        return $this->hasRole(Role::DOCTOR);
    }

    public function isPatient(): bool
    {
        return $this->hasRole(Role::PATIENT);
    }

    public function isNurse(): bool
    {
        return $this->hasRole(Role::NURSE);
    }

    public function hasPermission(string $permission): bool
    {
        return $this->role?->hasPermission($permission) ?? false;
    }

    // ======= SECURITY HELPERS =======

    /**
     * Cek apakah akun terkunci karena terlalu banyak percobaan login gagal
     */
    public function isLocked(): bool
    {
        if ($this->locked_until === null) return false;
        return $this->locked_until->isFuture();
    }

    /**
     * Increment gagal login & kunci akun jika sudah melebihi batas
     */
    public function incrementFailedLogin(): void
    {
        $this->increment('failed_login_attempts');

        // Kunci akun setelah 5 kali gagal selama 15 menit
        if ($this->failed_login_attempts >= 5) {
            $this->update([
                'locked_until' => now()->addMinutes(15),
            ]);
        }
    }

    /**
     * Reset failed login attempts setelah berhasil login
     */
    public function resetFailedLogin(string $ip): void
    {
        $this->update([
            'failed_login_attempts' => 0,
            'locked_until'          => null,
            'last_login_ip'         => $ip,
            'last_login_at'         => now(),
        ]);
    }

    // ======= SCOPES =======

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByRole($query, string $role)
    {
        return $query->whereHas('role', fn($q) => $q->where('name', $role));
    }
}
