<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan dasar untuk semua halaman web: halaman tidak boleh dimuat di iframe situs lain (clickjacking),
 * browser tidak menebak tipe file, URL lengkap tidak dikirim ke situs lain, dan HTTPS diingat browser.
 */
class SecurityHeaders
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Versi PHP tidak perlu diumumkan (header ini ditambahkan PHP sendiri bila expose_php aktif).
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
