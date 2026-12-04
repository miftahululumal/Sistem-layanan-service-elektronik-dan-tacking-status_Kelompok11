<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lapisan pertahanan tambahan anti-XSS: buang tag HTML & null-byte dari input teks.
 * (Output tetap di-escape oleh Blade `{{ }}`.) Password/token tidak disentuh.
 */
class SanitizeInput
{
    private const SKIP = ['password', 'password_confirmation', 'current_password', '_token', 'token'];

    public function handle(Request $request, Closure $next): Response
    {
        $request->merge($this->clean($request->input()));

        return $next($request);
    }

    private function clean(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array($key, self::SKIP, true)) {
                continue;
            }
            if (is_array($value)) {
                $data[$key] = $this->clean($value);
            } elseif (is_string($value)) {
                $data[$key] = trim(strip_tags(str_replace("\0", '', $value)));
            }
        }

        return $data;
    }
}
