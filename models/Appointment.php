<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'appointment_code',
        'patient_id',
        'doctor_id',
        'schedule_time',
        'duration_minutes',
        'status',
        'complaint',
        'notes',
        'queue_number',
        'is_online',
        'meeting_link',
        'created_by',
        'confirmed_by',
        'confirmed_at',
    ];

    protected $casts = [
        'schedule_time' => 'datetime',
        'confirmed_at'  => 'datetime',
        'is_online'     => 'boolean',
    ];

    // ======= RELATIONSHIPS =======

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmedBy()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function medicalRecord()
    {
        return $this->hasOne(MedicalRecord::class);
    }

    // ======= BOOT =======

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($appointment) {
            if (empty($appointment->appointment_code)) {
                $appointment->appointment_code = static::generateCode();
            }
        });
    }

    private static function generateCode(): string
    {
        $year   = now()->format('Y');
        $lastId = static::withTrashed()->count() + 1;
        return sprintf('APT-%s-%04d', $year, $lastId);
    }

    // ======= STATUS HELPERS =======

    public function isPending(): bool    { return $this->status === 'pending'; }
    public function isConfirmed(): bool  { return $this->status === 'confirmed'; }
    public function isCompleted(): bool  { return $this->status === 'completed'; }
    public function isCancelled(): bool  { return $this->status === 'cancelled'; }
    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'])
            && $this->schedule_time->isFuture();
    }

    // ======= SCOPES =======

    public function scopeUpcoming($query)
    {
        return $query->where('schedule_time', '>', now())
                     ->whereIn('status', ['pending', 'confirmed'])
                     ->orderBy('schedule_time');
    }

    public function scopeToday($query)
    {
        return $query->whereDate('schedule_time', today());
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }
}
