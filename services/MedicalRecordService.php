<?php

namespace App\Services;

use App\Models\MedicalRecord;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class MedicalRecordService
{
    /** Buat rekam medis baru dan hanya dokter yang sedang menangani atau admin yang bisa membuat **/
    public function create(array $data, User $createdBy): MedicalRecord
    {
        return DB::transaction(function () use ($data, $createdBy) {
            // Verifikasi appointment jika ada
            if (!empty($data['appointment_id'])) {
                $appointment = Appointment::findOrFail($data['appointment_id']);

                // Pastikan dokter yang membuat adalah dokter pada appointment tersebut
                if ($createdBy->isDoctor()) {
                    if ($appointment->doctor_id !== $createdBy->doctor->id) {
                        throw ValidationException::withMessages([
                            'appointment_id' => ['Anda bukan dokter yang menangani appointment ini.'],
                        ]);
                    }
                }

                // Pastikan appointment sudah confirmed atau in_progress
                if (!in_array($appointment->status, ['confirmed', 'in_progress', 'completed'])) {
                    throw ValidationException::withMessages([
                        'appointment_id' => ['Rekam medis hanya bisa dibuat untuk appointment yang sudah dikonfirmasi.'],
                    ]);
                }

                // Auto-update appointment status ke completed
                if ($appointment->status !== 'completed') {
                    $appointment->update(['status' => 'completed']);
                }
            }

            $record = MedicalRecord::create([
                'patient_id'      => $data['patient_id'],
                'doctor_id'       => $createdBy->isDoctor() ? $createdBy->doctor->id : $data['doctor_id'],
                'appointment_id'  => $data['appointment_id'] ?? null,
                'chief_complaint' => $data['chief_complaint'],
                'diagnosis'       => $data['diagnosis'],
                'diagnosis_code'  => $data['diagnosis_code'] ?? null,
                'treatment'       => $data['treatment'],
                'prescription'    => $data['prescription'] ?? null,
                'vital_signs'     => $data['vital_signs'] ?? null,
                'lab_results'     => $data['lab_results'] ?? null,
                'notes'           => $data['notes'] ?? null,
                'follow_up_notes' => $data['follow_up_notes'] ?? null,
                'follow_up_date'  => $data['follow_up_date'] ?? null,
                'created_by'      => $createdBy->id,
                'record_date'     => now(),
            ]);

            // Audit log
            $this->logAudit($createdBy, 'create', $record, null, $record->toArray());

            Log::info('Medical record created', [
                'record_id'  => $record->id,
                'code'       => $record->record_code,
                'patient_id' => $record->patient_id,
                'doctor_id'  => $record->doctor_id,
                'created_by' => $createdBy->id,
            ]);

            return $record->load(['patient', 'doctor.user', 'appointment']);
        });
    }

    /**
     * Update rekam medis
     * Hanya dokter pembuat atau admin yang bisa update
     */
    public function update(MedicalRecord $record, array $data, User $updatedBy): MedicalRecord
    {
        return DB::transaction(function () use ($record, $data, $updatedBy) {
            // Otorisasi
            if ($updatedBy->isDoctor() && $record->created_by !== $updatedBy->id) {
                abort(403, 'Anda tidak memiliki akses untuk mengubah rekam medis ini.');
            }

            $oldData = $record->toArray();

            $record->update([
                'chief_complaint' => $data['chief_complaint'] ?? $record->chief_complaint,
                'diagnosis'       => $data['diagnosis'] ?? $record->diagnosis,
                'diagnosis_code'  => $data['diagnosis_code'] ?? $record->diagnosis_code,
                'treatment'       => $data['treatment'] ?? $record->treatment,
                'prescription'    => $data['prescription'] ?? $record->prescription,
                'vital_signs'     => $data['vital_signs'] ?? $record->vital_signs,
                'lab_results'     => $data['lab_results'] ?? $record->lab_results,
                'notes'           => $data['notes'] ?? $record->notes,
                'follow_up_notes' => $data['follow_up_notes'] ?? $record->follow_up_notes,
                'follow_up_date'  => $data['follow_up_date'] ?? $record->follow_up_date,
                'updated_by'      => $updatedBy->id,
            ]);

            // Audit log perubahan
            $this->logAudit($updatedBy, 'update', $record, $oldData, $record->fresh()->toArray());

            return $record->fresh(['patient', 'doctor.user']);
        });
    }

    /**
     * Akses rekam medis dengan otorisasi berbasis RBAC
     */
    public function getForUser(User $user, array $filters = [], int $perPage = 15)
    {
        $query = MedicalRecord::with(['patient', 'doctor.user', 'appointment'])
            ->orderByDesc('record_date');

        // Batasi akses berdasarkan role
        if ($user->isPatient()) {
            // Pasien hanya bisa lihat rekam medisnya sendiri
            $query->where('patient_id', $user->patient->id);
        } elseif ($user->isDoctor()) {
            // Dokter hanya bisa lihat rekam medis pasiennya
            $query->where('doctor_id', $user->doctor->id);
        }
        // Admin dan nurse bisa lihat semua

        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }
        if (!empty($filters['doctor_id'])) {
            $query->where('doctor_id', $filters['doctor_id']);
        }

        // Audit log untuk akses data sensitif
        $this->logAudit($user, 'read', null, null, ['filters' => $filters]);

        return $query->paginate($perPage);
    }

    /**
     * Private: Simpan audit log
     */
    private function logAudit(User $user, string $action, ?MedicalRecord $record, ?array $oldData, ?array $newData): void
    {
        try {
            DB::table('audit_logs')->insert([
                'user_id'     => $user->id,
                'action'      => $action,
                'model_type'  => 'MedicalRecord',
                'model_id'    => $record?->id ?? 0,
                'old_values'  => $oldData ? json_encode($oldData) : null,
                'new_values'  => $newData ? json_encode($newData) : null,
                'ip_address'  => request()->ip() ?? '0.0.0.0',
                'user_agent'  => request()->userAgent(),
                'description' => "Medical record {$action} by user #{$user->id}",
                'created_at'  => now(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to write audit log', ['error' => $e->getMessage()]);
        }
    }
}
