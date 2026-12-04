<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Header keamanan: CSP (anti-XSS), anti-clickjacking, nosniff, HSTS, dsb. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $dev = '';
        if (is_file(public_path('hot'))) {            // Vite dev server aktif
            $host = trim((string) file_get_contents(public_path('hot')));
            $ws = str_replace(['http://', 'https://'], ['ws://', 'wss://'], $host);
            $dev = " {$host} {$ws}";
        }

        $csp = "default-src 'self'; "
            ."script-src 'self'{$dev}; "
            ."style-src 'self' 'unsafe-inline'{$dev}; "
            ."img-src 'self' data: blob:; "
            ."font-src 'self' data:; "
            ."connect-src 'self'{$dev}; "
            ."object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
