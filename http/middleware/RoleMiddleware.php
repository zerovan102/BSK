<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Role;
use Symfony\Component\HttpFoundation\Response;

/**
 * RoleMiddleware — RBAC enforcement
 *
 * Penggunaan di routes:
 *   Route::middleware(['auth:sanctum', 'role:admin'])
 *   Route::middleware(['auth:sanctum', 'role:admin,doctor'])  // admin ATAU doctor
 *   Route::middleware(['auth:sanctum', 'permission:create-record'])
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Please login.',
                'code'    => 'UNAUTHENTICATED',
            ], 401);
        }

        // Cek apakah akun masih aktif
        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda tidak aktif.',
                'code'    => 'ACCOUNT_INACTIVE',
            ], 403);
        }

        // Cek apakah role cocok (bisa multiple role)
        if (!empty($roles) && !$user->hasAnyRole($roles)) {
            return response()->json([
                'success'    => false,
                'message'    => 'Anda tidak memiliki akses ke resource ini.',
                'code'       => 'FORBIDDEN',
                'required'   => $roles,
                'your_role'  => $user->role?->name,
            ], 403);
        }

        return $next($request);
    }
}
