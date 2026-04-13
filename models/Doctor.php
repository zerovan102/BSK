<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Doctor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'doctor_code',
        'name',
        'specialization',
        'license_number',
        'phone',
        'bio',
        'consultation_fee',
        'available_days',
        'practice_start_time',
        'practice_end_time',
        'slot_duration_minutes',
        'is_available',
    ];

    protected $casts = [
        'available_days'     => 'array',
        'is_available'       => 'boolean',
        'consultation_fee'   => 'integer',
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

        static::creating(function ($doctor) {
            if (empty($doctor->doctor_code)) {
                $doctor->doctor_code = static::generateCode();
            }
        });
    }

    private static function generateCode(): string
    {
        $year   = now()->format('Y');
        $lastId = static::withTrashed()->count() + 1;
        return sprintf('DOC-%s-%04d', $year, $lastId);
    }

    // ======= HELPERS =======

    /**
     * Cek apakah dokter tersedia pada hari tertentu
     */
    public function isAvailableOnDay(string $day): bool
    {
        if (!$this->is_available) return false;
        if (empty($this->available_days)) return false;
        return in_array(strtolower($day), $this->available_days);
    }

    /**
     * Dapatkan slot waktu yang tersedia untuk tanggal tertentu
     */
    public function getAvailableSlots(\Carbon\Carbon $date): array
    {
        if (!$this->isAvailableOnDay(strtolower($date->dayName))) {
            return [];
        }

        $slots    = [];
        $start    = \Carbon\Carbon::parse($date->format('Y-m-d') . ' ' . $this->practice_start_time);
        $end      = \Carbon\Carbon::parse($date->format('Y-m-d') . ' ' . $this->practice_end_time);
        $duration = $this->slot_duration_minutes;

        // Dapatkan appointment yang sudah ada
        $bookedSlots = $this->appointments()
            ->whereDate('schedule_time', $date->format('Y-m-d'))
            ->whereIn('status', ['pending', 'confirmed', 'in_progress'])
            ->pluck('schedule_time')
            ->map(fn($dt) => \Carbon\Carbon::parse($dt)->format('H:i'))
            ->toArray();

        $current = $start->copy();
        while ($current->lt($end)) {
            $timeStr = $current->format('H:i');
            $slots[] = [
                'time'         => $timeStr,
                'datetime'     => $current->format('Y-m-d H:i:s'),
                'is_available' => !in_array($timeStr, $bookedSlots),
            ];
            $current->addMinutes($duration);
        }

        return $slots;
    }

    // ======= SCOPES =======

    public function scopeAvailable($query)
    {
        return $query->where('is_available', true);
    }

    public function scopeBySpecialization($query, string $spec)
    {
        return $query->where('specialization', $spec);
    }
}
