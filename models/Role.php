<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'display_name',
        'description',
        'permissions',
        'is_active',
    ];

    protected $casts = [
        'permissions' => 'array',
        'is_active'   => 'boolean',
    ];

    // ======= RELATIONSHIPS =======

    public function users()
    {
        return $this->hasMany(User::class);
    }

    // ======= SCOPES =======

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // ======= HELPERS =======

    /**
     * Cek apakah role memiliki permission tertentu
     */
    public function hasPermission(string $permission): bool
    {
        if (empty($this->permissions)) return false;
        return in_array($permission, $this->permissions) || in_array('*', $this->permissions);
    }

    /**
     * Konstanta nama role
     */
    const ADMIN   = 'admin';
    const DOCTOR  = 'doctor';
    const PATIENT = 'patient';
    const NURSE   = 'nurse';
}
