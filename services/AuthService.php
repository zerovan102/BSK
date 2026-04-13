<?php

namespace App\Services;

use App\Models\User;
use App\Models\Role;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /** Login user dengan security checks **/
    public function login(array $credentials, string $ipAddress, string $userAgent): array
    {
        $user = User::with('role')
            ->where('email', $credentials['email'])
            ->first();

        // Validasi user ditemukan
        if (!$user) {
            // Hindari timing attack - tetap hash meski user tidak ada
            Hash::make('dummy_password_to_prevent_timing_attack');
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        // Cek apakah akun aktif
        if (!$user->is_active) {
            Log::warning('Login attempt on inactive account', ['email' => $credentials['email'], 'ip' => $ipAddress]);
            throw ValidationException::withMessages([
                'email' => ['Akun Anda tidak aktif. Hubungi administrator.'],
            ]);
        }

        // Cek account lockout
        if ($user->isLocked()) {
            $minutesLeft = now()->diffInMinutes($user->locked_until, false);
            throw ValidationException::withMessages([
                'email' => ["Akun terkunci karena terlalu banyak percobaan login. Coba lagi dalam {$minutesLeft} menit."],
            ]);
        }

        // Verifikasi password
        if (!Hash::check($credentials['password'], $user->password)) {
            $user->incrementFailedLogin();

            $attemptsLeft = max(0, 5 - $user->fresh()->failed_login_attempts);
            Log::warning('Failed login attempt', ['email' => $credentials['email'], 'ip' => $ipAddress]);

            throw ValidationException::withMessages([
                'email' => ["Email atau password salah. Sisa percobaan: {$attemptsLeft}"],
            ]);
        }

        // Login berhasil - reset failed attempts
        $user->resetFailedLogin($ipAddress);

        // Hapus token lama (opsional: max 3 active sessions)
        $activeTokens = $user->tokens()->whereNull('expires_at')->orWhere('expires_at', '>', now())->count();
        if ($activeTokens >= 3) {
            $user->tokens()->oldest()->first()?->delete();
        }

        // Generate token dengan expiry
        $tokenExpiry  = now()->addHours(config('sanctum.expiration', 24));
        $abilities    = $this->getAbilitiesForRole($user->role->name);
        $token        = $user->createToken(
            name:        "login_from_{$ipAddress}",
            abilities:   $abilities,
            expiresAt:   $tokenExpiry,
        );

        Log::info('Successful login', ['user_id' => $user->id, 'role' => $user->role->name, 'ip' => $ipAddress]);

        return [
            'user'         => $this->formatUserData($user),
            'token'        => $token->plainTextToken,
            'token_type'   => 'Bearer',
            'expires_at'   => $tokenExpiry->toIso8601String(),
            'abilities'    => $abilities,
        ];
    }

    /** Register user baru **/
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            // Default role: patient
            $role = Role::where('name', $data['role'] ?? Role::PATIENT)->firstOrFail();

            $user = User::create([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => $data['password'], // Auto-hashed via model cast
                'role_id'  => $role->id,
            ]);

            // Buat profil sesuai role
            if ($role->name === Role::PATIENT) {
                Patient::create([
                    'user_id'    => $user->id,
                    'name'       => $data['name'],
                    'birth_date' => $data['birth_date'] ?? now()->subYears(20)->toDateString(),
                    'gender'     => $data['gender'] ?? 'male',
                ]);
            } elseif ($role->name === Role::DOCTOR) {
                Doctor::create([
                    'user_id'        => $user->id,
                    'name'           => $data['name'],
                    'specialization' => $data['specialization'] ?? 'Umum',
                    'license_number' => $data['license_number'] ?? 'TEMP-' . $user->id,
                ]);
            }

            Log::info('New user registered', ['user_id' => $user->id, 'role' => $role->name]);

            return ['user' => $this->formatUserData($user->load('role'))];
        });
    }

    /** Logout - Revoke token saat ini **/
    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
        Log::info('User logged out', ['user_id' => $user->id]);
    }

    /** Logout dari semua device **/
    public function logoutAll(User $user): void
    {
        $user->tokens()->delete();
        Log::info('User logged out from all devices', ['user_id' => $user->id]);
    }

    /** Refresh token - generate token baru **/
    public function refreshToken(User $user, string $ipAddress): array
    {
        // Hapus token lama
        $user->currentAccessToken()->delete();

        $abilities   = $this->getAbilitiesForRole($user->role->name);
        $tokenExpiry = now()->addHours(24);
        $token       = $user->createToken(
            name:      "refreshed_from_{$ipAddress}",
            abilities: $abilities,
            expiresAt: $tokenExpiry,
        );

        return [
            'token'      => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $tokenExpiry->toIso8601String(),
        ];
    }

    private function getAbilitiesForRole(string $role): array
    {
        return match ($role) {
            Role::ADMIN   => ['*'],
            Role::DOCTOR  => ['read', 'create-record', 'update-record', 'read-appointment', 'update-appointment'],
            Role::NURSE   => ['read', 'read-appointment', 'update-appointment-status'],
            Role::PATIENT => ['read-own', 'create-appointment', 'cancel-own-appointment'],
            default       => ['read-own'],
        };
    }

    private function formatUserData(User $user): array
    {
        return [
            'id'    => $user->id,
            'name'  => $user->name,
            'email' => $user->email,
            'role'  => [
                'name'         => $user->role->name,
                'display_name' => $user->role->display_name,
            ],
            'profile' => match ($user->role->name) {
                Role::PATIENT => $user->patient ? ['id' => $user->patient->id, 'code' => $user->patient->patient_code] : null,
                Role::DOCTOR  => $user->doctor  ? ['id' => $user->doctor->id,  'code' => $user->doctor->doctor_code]   : null,
                default       => null,
            },
        ];
    }
}
