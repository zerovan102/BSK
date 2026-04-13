<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * AuthController — Menangani autentikasi via Sanctum token
 *
 * POST /api/auth/login
 * POST /api/auth/register
 * POST /api/auth/logout
 * POST /api/auth/logout-all
 * POST /api/auth/refresh
 * GET  /api/auth/me
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    /**
     * Login user
     * Rate limit: 5 request/menit per IP (via throttle:5,1 middleware)
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email'    => ['required', 'email:rfc,dns', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:128'],
        ]);

        try {
            $result = $this->authService->login(
                credentials: $validated,
                ipAddress:   $request->ip(),
                userAgent:   $request->userAgent() ?? '',
            );

            return $this->successResponse('Login berhasil.', $result);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->errorResponse($e->errors()['email'][0] ?? 'Login gagal.', 401);
        }
    }

    /**
     * Register user baru (pasien)
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'min:2', 'max:100'],
            'email'      => ['required', 'email:rfc,dns', 'max:255', 'unique:users,email'],
            'password'   => ['required', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
            'birth_date' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'gender'     => ['required', 'in:male,female'],
            'phone'      => ['nullable', 'string', 'regex:/^[0-9\+\-\s]{8,20}$/'],
        ], [
            'email.unique'   => 'Email sudah terdaftar.',
            'password.min'   => 'Password minimal 8 karakter.',
        ]);

        try {
            $result = $this->authService->register($validated);
            return $this->successResponse('Registrasi berhasil. Silakan login.', $result, 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Registrasi gagal: ' . $e->getMessage(), 422);
        }
    }

    /**
     * Logout (revoke current token)
     */
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());
        return $this->successResponse('Logout berhasil.');
    }

    /**
     * Logout dari semua device
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $this->authService->logoutAll($request->user());
        return $this->successResponse('Berhasil logout dari semua perangkat.');
    }

    /**
     * Refresh token
     */
    public function refresh(Request $request): JsonResponse
    {
        $result = $this->authService->refreshToken($request->user(), $request->ip());
        return $this->successResponse('Token berhasil diperbarui.', $result);
    }

    /**
     * Get current authenticated user
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['role', 'patient', 'doctor']);
        return $this->successResponse('Data user.', [
            'id'       => $user->id,
            'name'     => $user->name,
            'email'    => $user->email,
            'role'     => ['name' => $user->role->name, 'display_name' => $user->role->display_name],
            'profile'  => $user->patient ?? $user->doctor,
            'is_active'=> $user->is_active,
        ]);
    }

    // ======= HELPER RESPONSES =======

    private function successResponse(string $message, array $data = [], int $status = 200): JsonResponse
    {
        return response()->json([
            'success'   => true,
            'message'   => $message,
            'data'      => $data,
            'timestamp' => now()->toIso8601String(),
        ], $status);
    }

    private function errorResponse(string $message, int $status = 400, array $errors = []): JsonResponse
    {
        return response()->json([
            'success'   => false,
            'message'   => $message,
            'errors'    => $errors,
            'timestamp' => now()->toIso8601String(),
        ], $status);
    }
}
