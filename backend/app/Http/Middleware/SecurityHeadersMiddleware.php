<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        if ($request->is('api/*')) {
            $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
            $isSafeRasterImage = str_starts_with($contentType, 'image/') && ! str_contains($contentType, 'svg');

            $response->headers->set(
                'Content-Security-Policy',
                $isSafeRasterImage
                    ? "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'none'"
                    : "default-src 'none'; frame-ancestors 'none'",
            );

            if ($request->user() !== null && ! $response->headers->has('Cache-Control')) {
                $response->headers->set('Cache-Control', 'no-store, private');
            } elseif ($request->user() !== null && ! $request->is('api/v1/public/*')) {
                $response->headers->set('Cache-Control', 'no-store, private');
            }
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
