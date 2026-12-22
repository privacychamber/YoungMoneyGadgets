<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CacheIsolationMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Enforce strict cache bypass for LiteSpeed/CDN on all dynamic, personal, session, cart, checkout, admin, API, and webhook routes
        $privatePrefixes = ['cart', 'checkout', 'account', 'admin', 'api', 'hooks', 'wishlist', 'track', 'compare'];
        $path = trim($request->path(), '/');
        $isPrivate = false;
        foreach ($privatePrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                $isPrivate = true;
                break;
            }
        }

        if ($isPrivate || $request->user() || $request->method() !== 'GET') {
            $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('X-LiteSpeed-Cache-Control', 'no-cache');
        } else {
            // Public catalog/home: safe short private/revalidate header when session cookie exists
            $response->headers->set('Vary', 'Cookie, Accept-Encoding');
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }
}
