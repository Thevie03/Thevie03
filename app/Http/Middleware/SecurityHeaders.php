<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Headers de sécurité
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // En développement (npm run dev), autoriser le serveur Vite local. Jamais en production.
        $viteHttp = '';
        $viteWs = '';
        if (app()->environment('local') && is_file(public_path('hot'))) {
            $hot = rtrim(trim((string) file_get_contents(public_path('hot'))), '/');
            if (preg_match('#^https?://[^\s;\'"]+$#', $hot)) {
                $viteHttp = ' ' . $hot;
                $viteWs = ' ' . preg_replace('#^http#', 'ws', $hot);
            }
        }

        // Content Security Policy (CSP) - Basique, peut être ajusté selon les besoins
        $csp = "default-src 'self'; " .
               "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.bunny.net{$viteHttp}; " .
               "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.bunny.net{$viteHttp}; " .
               "font-src 'self' data: https://fonts.bunny.net https://cdnjs.cloudflare.com{$viteHttp}; " .
               "img-src 'self' data: https:; " .
               "connect-src 'self'{$viteHttp}{$viteWs}; " .
               "worker-src 'self'; " .
               "manifest-src 'self'; " .
               "frame-ancestors 'self';";

        $response->headers->set('Content-Security-Policy', $csp);

        // Permissions Policy
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');

        // Forcer HTTPS côté navigateur (uniquement si le site est déjà servi en HTTPS)
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}


