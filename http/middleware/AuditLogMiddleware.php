<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * AuditLogMiddleware
 *
 * Mencatat semua akses ke endpoint sensitif ke dalam audit_logs.
 * Digunakan untuk compliance, forensik, dan deteksi anomali.
 */
class AuditLogMiddleware
{
    // Endpoint yang memerlukan audit log (pattern)
    private const AUDITED_PATTERNS = [
        'api/medical-records',
        'api/appointments',
        'api/admin',
        'api/auth/logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        $response  = $next($request);
        $duration  = round((microtime(true) - $startTime) * 1000, 2); // ms

        // Hanya log endpoint sensitif
        if ($this->shouldAudit($request)) {
            $this->writeLog($request, $response, $duration);
        }

        return $response;
    }

    private function shouldAudit(Request $request): bool
    {
        $path = $request->path();
        foreach (self::AUDITED_PATTERNS as $pattern) {
            if (str_contains($path, $pattern)) {
                return true;
            }
        }
        return false;
    }

    private function writeLog(Request $request, Response $response, float $duration): void
    {
        try {
            $user = $request->user();

            $logData = [
                'user_id'     => $user?->id,
                'action'      => $request->method(),
                'model_type'  => 'HttpRequest',
                'model_id'    => 0,
                'old_values'  => null,
                'new_values'  => json_encode([
                    'url'         => $request->fullUrl(),
                    'method'      => $request->method(),
                    'status_code' => $response->getStatusCode(),
                    'duration_ms' => $duration,
                    'user_role'   => $user?->role?->name,
                ]),
                'ip_address'  => $request->ip(),
                'user_agent'  => substr($request->userAgent() ?? '', 0, 255),
                'description' => "{$request->method()} {$request->path()} → {$response->getStatusCode()}",
                'created_at'  => now(),
            ];

            DB::table('audit_logs')->insert($logData);

            // Deteksi anomali: response error dari endpoint sensitif
            if ($response->getStatusCode() >= 400 && $user) {
                Log::warning('Suspicious activity detected', [
                    'user_id'     => $user->id,
                    'path'        => $request->path(),
                    'status'      => $response->getStatusCode(),
                    'ip'          => $request->ip(),
                ]);
            }
        } catch (\Exception $e) {
            // Jangan sampai audit log failure merusak response
            Log::error('Audit log failed', ['error' => $e->getMessage()]);
        }
    }
}
