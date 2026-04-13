<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AppointmentService;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * AppointmentController
 *
 * GET    /api/appointments              - List (filtered by role)
 * POST   /api/appointments              - Book appointment
 * GET    /api/appointments/{id}         - Detail
 * PATCH  /api/appointments/{id}/confirm - Konfirmasi (doctor/admin)
 * PATCH  /api/appointments/{id}/cancel  - Cancel
 * GET    /api/doctors/{id}/slots        - Available slots
 */
class AppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentService $appointmentService
    ) {}

    /**
     * List appointments (filtered by role)
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'date', 'doctor_id']);
        $result  = $this->appointmentService->getList(
            user:    $request->user(),
            filters: $filters,
            perPage: min((int) $request->get('per_page', 15), 50),
        );

        return response()->json([
            'success' => true,
            'data'    => $result->items(),
            'meta'    => [
                'total'        => $result->total(),
                'per_page'     => $result->perPage(),
                'current_page' => $result->currentPage(),
                'last_page'    => $result->lastPage(),
            ],
        ]);
    }

    /**
     * Book appointment baru
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'doctor_id'     => ['required', 'integer', 'exists:doctors,id'],
            'schedule_time' => ['required', 'date_format:Y-m-d H:i', 'after:now'],
            'complaint'     => ['nullable', 'string', 'min:10', 'max:1000'],
            'is_online'     => ['boolean'],
            'patient_id'    => ['required_unless:role,patient', 'integer', 'exists:patients,id'],
        ], [
            'schedule_time.after' => 'Jadwal harus di masa depan.',
            'doctor_id.exists'    => 'Dokter tidak ditemukan.',
        ]);

        try {
            $appointment = $this->appointmentService->book($validated, $request->user());

            return response()->json([
                'success' => true,
                'message' => 'Appointment berhasil dibuat.',
                'data'    => $this->formatAppointment($appointment),
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat appointment.',
                'errors'  => $e->errors(),
            ], 422);
        }
    }

    /**
     * Detail appointment
     */
    public function show(Request $request, Appointment $appointment): JsonResponse
    {
        // Otorisasi: pasien hanya bisa lihat miliknya
        if ($request->user()->isPatient()) {
            $patientId = $request->user()->patient?->id;
            abort_if($appointment->patient_id !== $patientId, 403, 'Akses ditolak.');
        }

        return response()->json([
            'success' => true,
            'data'    => $this->formatAppointment($appointment->load(['patient.user', 'doctor.user', 'medicalRecord'])),
        ]);
    }

    /**
     * Konfirmasi appointment (dokter/admin)
     */
    public function confirm(Request $request, Appointment $appointment): JsonResponse
    {
        try {
            $result = $this->appointmentService->confirm($appointment, $request->user());
            return response()->json([
                'success' => true,
                'message' => 'Appointment dikonfirmasi.',
                'data'    => $this->formatAppointment($result),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        }
    }

    /**
     * Cancel appointment
     */
    public function cancel(Request $request, Appointment $appointment): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $result = $this->appointmentService->cancel($appointment, $request->user(), $validated['reason'] ?? null);
            return response()->json([
                'success' => true,
                'message' => 'Appointment dibatalkan.',
                'data'    => $this->formatAppointment($result),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        }
    }

    /**
     * Available slots dokter
     */
    public function availableSlots(Request $request, int $doctorId): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $slots = $this->appointmentService->getAvailableSlots($doctorId, $validated['date']);

        return response()->json([
            'success' => true,
            'data'    => ['slots' => $slots, 'date' => $validated['date']],
        ]);
    }

    private function formatAppointment(Appointment $apt): array
    {
        return [
            'id'               => $apt->id,
            'code'             => $apt->appointment_code,
            'patient'          => $apt->patient ? ['id' => $apt->patient->id, 'name' => $apt->patient->name, 'code' => $apt->patient->patient_code] : null,
            'doctor'           => $apt->doctor  ? ['id' => $apt->doctor->id,  'name' => $apt->doctor->name,  'code' => $apt->doctor->doctor_code, 'specialization' => $apt->doctor->specialization] : null,
            'schedule_time'    => $apt->schedule_time?->toIso8601String(),
            'duration_minutes' => $apt->duration_minutes,
            'status'           => $apt->status,
            'complaint'        => $apt->complaint,
            'notes'            => $apt->notes,
            'is_online'        => $apt->is_online,
            'queue_number'     => $apt->queue_number,
            'confirmed_at'     => $apt->confirmed_at?->toIso8601String(),
            'created_at'       => $apt->created_at?->toIso8601String(),
        ];
    }
}
