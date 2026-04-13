<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    /**BOOK APPOINTMENT — ANTI DOUBLE BOOKING **/
    public function book(array $data, User $createdBy): Appointment
    {
        return DB::transaction(function () use ($data, $createdBy) {
            $scheduleTime = Carbon::parse($data['schedule_time']);

            // --- Step 1: Lock doctor row (pessimistic locking) ---
            $doctor = Doctor::where('id', $data['doctor_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (!$doctor->is_available) {
                throw ValidationException::withMessages([
                    'doctor_id' => ['Dokter tidak tersedia untuk menerima appointment.'],
                ]);
            }

            // --- Step 2: Cek double booking (termasuk jendela waktu) ---
            $slotDuration = $doctor->slot_duration_minutes;
            $slotEnd      = (clone $scheduleTime)->addMinutes($slotDuration);

            $conflict = Appointment::where('doctor_id', $doctor->id)
                ->whereIn('status', ['pending', 'confirmed', 'in_progress'])
                ->where(function ($query) use ($scheduleTime, $slotEnd) {
                    // Cek overlap: appointment yang sudah ada & membentuk conflict window
                    $query->where(function ($q) use ($scheduleTime, $slotEnd) {
                        $q->where('schedule_time', '<', $slotEnd)
                          ->whereRaw('DATE_ADD(schedule_time, INTERVAL duration_minutes MINUTE) > ?', [$scheduleTime]);
                    });
                })
                ->lockForUpdate() // Lock untuk cek ini juga
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'schedule_time' => ['Slot waktu ini sudah dipesan. Silakan pilih waktu lain.'],
                ]);
            }

            // --- Step 3: Cek hari kerja dokter ---
            $dayName    = strtolower($scheduleTime->dayName);
            $availDays  = $doctor->available_days ?? [];
            if (!empty($availDays) && !in_array($dayName, $availDays)) {
                throw ValidationException::withMessages([
                    'schedule_time' => ['Dokter tidak praktek pada hari ini.'],
                ]);
            }

            // --- Step 4: Cek jam praktik ---
            $requestTime = $scheduleTime->format('H:i:s');
            if ($doctor->practice_start_time && $doctor->practice_end_time) {
                if ($requestTime < $doctor->practice_start_time || $requestTime >= $doctor->practice_end_time) {
                    throw ValidationException::withMessages([
                        'schedule_time' => [
                            "Jadwal harus dalam jam praktik: {$doctor->practice_start_time} - {$doctor->practice_end_time}"
                        ],
                    ]);
                }
            }

            // --- Step 5: Dapatkan patient ---
            $patient = $createdBy->isPatient()
                ? $createdBy->patient
                : Patient::findOrFail($data['patient_id']);

            // --- Step 6: Buat appointment ---
            $appointment = Appointment::create([
                'patient_id'       => $patient->id,
                'doctor_id'        => $doctor->id,
                'schedule_time'    => $scheduleTime,
                'duration_minutes' => $slotDuration,
                'status'           => 'pending',
                'complaint'        => $data['complaint'] ?? null,
                'is_online'        => $data['is_online'] ?? false,
                'created_by'       => $createdBy->id,
            ]);

            Log::info('Appointment booked', [
                'appointment_id' => $appointment->id,
                'code'           => $appointment->appointment_code,
                'patient_id'     => $patient->id,
                'doctor_id'      => $doctor->id,
                'schedule'       => $scheduleTime->toIso8601String(),
                'created_by'     => $createdBy->id,
            ]);

            return $appointment->load(['patient.user', 'doctor.user']);
        });
    }

    /** Konfirmasi appointment oleh dokter atau admin **/
    public function confirm(Appointment $appointment, User $confirmedBy): Appointment
    {
        return DB::transaction(function () use ($appointment, $confirmedBy) {
            // Re-fetch dengan lock untuk mencegah race condition
            $appointment = Appointment::where('id', $appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$appointment->isPending()) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya appointment dengan status pending yang bisa dikonfirmasi.'],
                ]);
            }

            $appointment->update([
                'status'       => 'confirmed',
                'confirmed_by' => $confirmedBy->id,
                'confirmed_at' => now(),
            ]);

            Log::info('Appointment confirmed', [
                'appointment_id' => $appointment->id,
                'confirmed_by'   => $confirmedBy->id,
            ]);

            return $appointment->fresh(['patient.user', 'doctor.user']);
        });
    }

    /** Batalkan appointment **/
    public function cancel(Appointment $appointment, User $cancelledBy, string $reason = null): Appointment
    {
        return DB::transaction(function () use ($appointment, $cancelledBy, $reason) {
            $appointment = Appointment::where('id', $appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$appointment->canBeCancelled()) {
                throw ValidationException::withMessages([
                    'status' => ['Appointment ini tidak dapat dibatalkan.'],
                ]);
            }

            // Pastikan pasien hanya bisa cancel miliknya sendiri
            if ($cancelledBy->isPatient()) {
                $patientId = $cancelledBy->patient->id ?? null;
                if ($appointment->patient_id !== $patientId) {
                    abort(403, 'Anda tidak memiliki akses untuk membatalkan appointment ini.');
                }
            }

            $existingNotes = $appointment->notes ?? '';
            $appointment->update([
                'status' => 'cancelled',
                'notes'  => trim($existingNotes . "\n[Dibatalkan oleh: {$cancelledBy->name}] " . ($reason ?? '')),
            ]);

            return $appointment->fresh();
        });
    }

    /** Dapatkan appointment dengan filter dan pagination **/
    public function getList(User $user, array $filters = [], int $perPage = 15): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = Appointment::with(['patient', 'doctor.user'])
            ->orderBy('schedule_time', 'asc');

        // Filter berdasarkan role
        if ($user->isPatient()) {
            $query->where('patient_id', $user->patient->id);
        } elseif ($user->isDoctor()) {
            $query->where('doctor_id', $user->doctor->id);
        }

        // Filters
        if (!empty($filters['status'])) {
            $query->byStatus($filters['status']);
        }
        if (!empty($filters['date'])) {
            $query->whereDate('schedule_time', $filters['date']);
        }
        if (!empty($filters['doctor_id']) && ($user->isAdmin() || $user->isNurse())) {
            $query->where('doctor_id', $filters['doctor_id']);
        }

        return $query->paginate($perPage);
    }

    /** Dapatkan slot tersedia dokter **/
    public function getAvailableSlots(int $doctorId, string $date): array
    {
        $doctor = Doctor::findOrFail($doctorId);
        return $doctor->getAvailableSlots(Carbon::parse($date));
    }
}
