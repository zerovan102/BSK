<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SecurityHeadersMiddleware
 *
 * Menambahkan HTTP Security Headers ke setiap response untuk
 * mencegah serangan:
 * - XSS (Cross-Site Scripting)
 * - Clickjacking
 * - MIME-type sniffing
 * - Protocol downgrade (HSTS)
 * - Information disclosure
 * - Cross-site leaks
 */
class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // ===== HSTS (HTTP Strict Transport Security) =====
        // Paksa semua koneksi menggunakan HTTPS selama 1 tahun
        $response->headers->set(
            'Strict-Transport-Security',
            'max-age=31536000; includeSubDomains; preload'
        );

        // ===== Content Security Policy =====
        // Batasi sumber konten yang diizinkan (cegah XSS)
        $response->headers->set(
            'Content-Security-Policy',
            implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-" . $this->generateNonce() . "'",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
                "font-src 'self' https://fonts.gstatic.com",
                "img-src 'self' data: https:",
                "connect-src 'self'",
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "upgrade-insecure-requests",
            ])
        );

        // ===== X-Frame-Options =====
        // Cegah clickjacking - tidak bisa di-embed dalam iframe
        $response->headers->set('X-Frame-Options', 'DENY');

        // ===== X-Content-Type-Options =====
        // Cegah MIME sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // ===== X-XSS-Protection =====
        // Aktifkan browser XSS filter (legacy browsers)
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // ===== Referrer-Policy =====
        // Batasi informasi referrer yang dikirim
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // ===== Permissions-Policy =====
        // Nonaktifkan fitur browser yang tidak dibutuhkan
        $response->headers->set(
            'Permissions-Policy',
            implode(', ', [
                'geolocation=()',
                'microphone=()',
                'camera=()',
                'payment=()',
                'usb=()',
                'magnetometer=()',
                'gyroscope=()',
                'accelerometer=()',
            ])
        );

        // ===== Cache Control untuk API =====
        // Pastikan response sensitif tidak di-cache
        if ($request->is('api/*')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        // ===== Remove server fingerprint =====
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');
        $response->headers->set('X-Powered-By', 'Healthcare System');

        return $response;
    }

    private function generateNonce(): string
    {
        static $nonce = null;
        if ($nonce === null) {
            $nonce = base64_encode(random_bytes(16));
        }
        return $nonce;
    }
}
