<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicalRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'record_code',
        'patient_id',
        'doctor_id',
        'appointment_id',
        'chief_complaint',
        'diagnosis',
        'diagnosis_code',
        'treatment',
        'prescription',
        'vital_signs',
        'lab_results',
        'notes',
        'follow_up_notes',
        'follow_up_date',
        'created_by',
        'updated_by',
        'edit_history',
        'record_date',
    ];

    protected $casts = [
        'vital_signs'   => 'array',
        'edit_history'  => 'array',
        'record_date'   => 'datetime',
        'follow_up_date'=> 'date',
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

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // ======= BOOT =======

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($record) {
            if (empty($record->record_code)) {
                $record->record_code = static::generateCode();
            }
            if (empty($record->record_date)) {
                $record->record_date = now();
            }
        });

        // Track perubahan di edit_history
        static::updating(function ($record) {
            $history = $record->edit_history ?? [];
            $history[] = [
                'edited_at' => now()->toIso8601String(),
                'edited_by' => auth()->id(),
                'old_data'  => $record->getOriginal(),
            ];
            $record->edit_history = $history;
        });
    }

    private static function generateCode(): string
    {
        $year   = now()->format('Y');
        $lastId = static::withTrashed()->count() + 1;
        return sprintf('REC-%s-%04d', $year, $lastId);
    }

    // ======= SCOPES =======

    public function scopeByPatient($query, int $patientId)
    {
        return $query->where('patient_id', $patientId)->orderByDesc('record_date');
    }

    public function scopeByDoctor($query, int $doctorId)
    {
        return $query->where('doctor_id', $doctorId)->orderByDesc('record_date');
    }
}
