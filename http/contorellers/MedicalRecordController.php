<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MedicalRecordService;
use App\Models\MedicalRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * MedicalRecordController — Data medis sensitif (dilindungi RBAC)
 *
 * GET    /api/medical-records           - List (by role)
 * POST   /api/medical-records           - Buat rekam medis (doctor/admin)
 * GET    /api/medical-records/{id}      - Detail
 * PUT    /api/medical-records/{id}      - Update (doctor pembuat/admin)
 * DELETE /api/medical-records/{id}      - Soft delete (admin only)
 */
class MedicalRecordController extends Controller
{
    public function __construct(
        private readonly MedicalRecordService $medicalRecordService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['patient_id', 'doctor_id']);
        $result  = $this->medicalRecordService->getForUser(
            user:    $request->user(),
            filters: $filters,
            perPage: min((int) $request->get('per_page', 15), 50),
        );

        return response()->json([
            'success' => true,
            'data'    => $result->items(),
            'meta'    => [
                'total'        => $result->total(),
                'current_page' => $result->currentPage(),
                'last_page'    => $result->lastPage(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'patient_id'      => ['required', 'integer', 'exists:patients,id'],
            'appointment_id'  => ['nullable', 'integer', 'exists:appointments,id'],
            'doctor_id'       => ['required_if:role,admin', 'integer', 'exists:doctors,id'],
            'chief_complaint' => ['required', 'string', 'min:10', 'max:2000'],
            'diagnosis'       => ['required', 'string', 'min:3', 'max:2000'],
            'diagnosis_code'  => ['nullable', 'string', 'max:20'],
            'treatment'       => ['required', 'string', 'min:3', 'max:5000'],
            'prescription'    => ['nullable', 'string', 'max:5000'],
            'vital_signs'     => ['nullable', 'array'],
            'vital_signs.blood_pressure' => ['nullable', 'string', 'max:20'],
            'vital_signs.pulse'          => ['nullable', 'integer', 'min:20', 'max:300'],
            'vital_signs.temperature'    => ['nullable', 'numeric', 'min:30', 'max:45'],
            'vital_signs.weight'         => ['nullable', 'numeric', 'min:1', 'max:500'],
            'vital_signs.height'         => ['nullable', 'numeric', 'min:30', 'max:300'],
            'lab_results'     => ['nullable', 'string', 'max:10000'],
            'notes'           => ['nullable', 'string', 'max:5000'],
            'follow_up_notes' => ['nullable', 'string', 'max:2000'],
            'follow_up_date'  => ['nullable', 'date', 'after:today'],
        ]);

        try {
            $record = $this->medicalRecordService->create($validated, $request->user());
            return response()->json([
                'success' => true,
                'message' => 'Rekam medis berhasil dibuat.',
                'data'    => $record,
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function show(Request $request, MedicalRecord $medicalRecord): JsonResponse
    {
        // Pasien hanya bisa lihat miliknya sendiri
        if ($request->user()->isPatient()) {
            abort_if($medicalRecord->patient_id !== $request->user()->patient?->id, 403, 'Akses ditolak.');
        }

        return response()->json([
            'success' => true,
            'data'    => $medicalRecord->load(['patient', 'doctor.user', 'appointment', 'createdBy']),
        ]);
    }

    public function update(Request $request, MedicalRecord $medicalRecord): JsonResponse
    {
        $validated = $request->validate([
            'chief_complaint' => ['sometimes', 'string', 'min:10', 'max:2000'],
            'diagnosis'       => ['sometimes', 'string', 'min:3', 'max:2000'],
            'treatment'       => ['sometimes', 'string', 'min:3', 'max:5000'],
            'prescription'    => ['nullable', 'string', 'max:5000'],
            'vital_signs'     => ['nullable', 'array'],
            'lab_results'     => ['nullable', 'string', 'max:10000'],
            'notes'           => ['nullable', 'string', 'max:5000'],
            'follow_up_notes' => ['nullable', 'string', 'max:2000'],
            'follow_up_date'  => ['nullable', 'date'],
        ]);

        try {
            $record = $this->medicalRecordService->update($medicalRecord, $validated, $request->user());
            return response()->json([
                'success' => true,
                'message' => 'Rekam medis berhasil diperbarui.',
                'data'    => $record,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function destroy(MedicalRecord $medicalRecord): JsonResponse
    {
        // Soft delete - hanya admin
        $medicalRecord->delete();
        return response()->json([
            'success' => true,
            'message' => 'Rekam medis dihapus (soft delete).',
        ]);
    }
}
