<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\MedicalRecordController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\PatientController;

/*
|--------------------------------------------------------------------------
| API Routes — Sistem Kesehatan BSK
|--------------------------------------------------------------------------
|
| Struktur middleware:
|   - throttle:api       → Rate limiting global
|   - auth:sanctum       → Sanctum token auth
|   - role:admin         → RBAC role check
|   - audit.log          → Audit trail untuk endpoints sensitif
|
*/

// ======= PUBLIC ROUTES (No Auth Required) =======

// Auth — Rate limited ketat (5 request/menit)
Route::prefix('auth')->middleware(['throttle:auth'])->group(function () {
    Route::post('/login',    [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
});

// Health check (untuk monitoring)
Route::get('/health', function () {
    return response()->json([
        'status'    => 'ok',
        'timestamp' => now()->toIso8601String(),
        'version'   => '1.0.0',
    ]);
});

// ======= PROTECTED ROUTES (Auth Required) =======

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

    // ── Auth ────────────────────────────────────────────────
    Route::prefix('auth')->group(function () {
        Route::post('/logout',     [AuthController::class, 'logout']);
        Route::post('/logout-all', [AuthController::class, 'logoutAll']);
        Route::post('/refresh',    [AuthController::class, 'refresh']);
        Route::get('/me',          [AuthController::class, 'me']);
    });


    // ── Doctors ─────────────────────────────────────────────
    Route::prefix('doctors')->group(function () {
        // Semua authenticated user bisa lihat daftar dokter & slots
        Route::get('/',           [DoctorController::class, 'index']);
        Route::get('/{id}',       [DoctorController::class, 'show']);
        Route::get('/{id}/slots', [AppointmentController::class, 'availableSlots']);

        // Hanya admin yang bisa manage dokter
        Route::middleware('role:admin')->group(function () {
            Route::post('/',        [DoctorController::class, 'store']);
            Route::put('/{id}',     [DoctorController::class, 'update']);
            Route::delete('/{id}',  [DoctorController::class, 'destroy']);
        });
    });


    // ── Patients ─────────────────────────────────────────────
    Route::prefix('patients')->group(function () {
        // Admin dan dokter bisa lihat daftar pasien
        Route::middleware('role:admin,doctor,nurse')->group(function () {
            Route::get('/',     [PatientController::class, 'index']);
            Route::get('/{id}', [PatientController::class, 'show']);
        });

        // Admin manage pasien
        Route::middleware('role:admin')->group(function () {
            Route::post('/',       [PatientController::class, 'store']);
            Route::put('/{id}',    [PatientController::class, 'update']);
            Route::delete('/{id}', [PatientController::class, 'destroy']);
        });

        // Pasien bisa lihat profil sendiri
        Route::middleware('role:patient')->group(function () {
            Route::get('/me/profile',  [PatientController::class, 'myProfile']);
            Route::put('/me/profile',  [PatientController::class, 'updateMyProfile']);
        });
    });


    // ── Appointments ─────────────────────────────────────────
    Route::prefix('appointments')->middleware(['audit.log'])->group(function () {
        // Semua auth user bisa list (difilter by role di service)
        Route::get('/',    [AppointmentController::class, 'index']);
        Route::get('/{appointment}', [AppointmentController::class, 'show']);

        // Pasien dan admin bisa buat appointment
        Route::middleware('role:patient,admin')->group(function () {
            Route::post('/', [AppointmentController::class, 'store']);
        });

        // Semua bisa cancel (divalidasi di service)
        Route::patch('/{appointment}/cancel', [AppointmentController::class, 'cancel']);

        // Hanya dokter dan admin yang bisa konfirmasi
        Route::middleware('role:doctor,admin,nurse')->group(function () {
            Route::patch('/{appointment}/confirm',     [AppointmentController::class, 'confirm']);
            Route::patch('/{appointment}/in-progress', [AppointmentController::class, 'startProgress']);
            Route::patch('/{appointment}/complete',    [AppointmentController::class, 'complete']);
        });
    });


    // ── Medical Records ──────────────────────────────────────
    // Data sangat sensitif — semua endpoint dicatat di audit log
    Route::prefix('medical-records')->middleware(['audit.log'])->group(function () {
        // List: doctor, admin, nurse, patient (filtered by role)
        Route::get('/', [MedicalRecordController::class, 'index']);

        // Detail: pasien hanya lihat miliknya (dicek di controller)
        Route::get('/{medicalRecord}', [MedicalRecordController::class, 'show']);

        // Buat rekam medis - hanya dokter & admin
        Route::middleware('role:doctor,admin')->group(function () {
            Route::post('/', [MedicalRecordController::class, 'store']);
            Route::put('/{medicalRecord}', [MedicalRecordController::class, 'update']);
        });

        // Hapus - hanya admin
        Route::middleware('role:admin')->group(function () {
            Route::delete('/{medicalRecord}', [MedicalRecordController::class, 'destroy']);
        });
    });


    // ── Admin Panel ──────────────────────────────────────────
    Route::prefix('admin')->middleware(['role:admin'])->group(function () {
        Route::get('/dashboard', function () {
            return response()->json([
                'success' => true,
                'data' => [
                    'total_users'       => \App\Models\User::count(),
                    'total_patients'    => \App\Models\Patient::count(),
                    'total_doctors'     => \App\Models\Doctor::count(),
                    'today_appointments'=> \App\Models\Appointment::today()->count(),
                    'pending_appointments' => \App\Models\Appointment::byStatus('pending')->count(),
                ],
            ]);
        });

        Route::get('/audit-logs', function (\Illuminate\Http\Request $request) {
            $logs = \Illuminate\Support\Facades\DB::table('audit_logs')
                ->orderByDesc('created_at')
                ->paginate(50);
            return response()->json(['success' => true, 'data' => $logs]);
        });
    });

});
