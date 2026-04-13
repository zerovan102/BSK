<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'patient_code',
        'name',
        'birth_date',
        'gender',
        'phone',
        'address',
        'blood_type',
        'allergies',
        'chronic_conditions',
        'emergency_contact_name',
        'emergency_contact_phone',
        'insurance_number',
        'insurance_type',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    // ======= RELATIONSHIPS =======

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function medicalRecords()
    {
        return $this->hasMany(MedicalRecord::class);
    }

    // ======= BOOT =======

    protected static function boot()
    {
        parent::boot();

        // Auto-generate patient code
        static::creating(function ($patient) {
            if (empty($patient->patient_code)) {
                $patient->patient_code = static::generateCode();
            }
        });
    }

    private static function generateCode(): string
    {
        $year    = now()->format('Y');
        $lastId  = static::withTrashed()->count() + 1;
        return sprintf('PAT-%s-%04d', $year, $lastId);
    }

    // ======= COMPUTED ATTRIBUTES =======

    public function getAgeAttribute(): int
    {
        return $this->birth_date?->age ?? 0;
    }

    // ======= SCOPES =======

    public function scopeSearch($query, string $keyword)
    {
        return $query->where(function ($q) use ($keyword) {
            $q->where('name', 'like', "%{$keyword}%")
              ->orWhere('patient_code', 'like', "%{$keyword}%")
              ->orWhere('phone', 'like', "%{$keyword}%");
        });
    }
}
