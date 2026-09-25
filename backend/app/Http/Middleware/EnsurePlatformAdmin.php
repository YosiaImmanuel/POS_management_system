<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Proteksi route panel platform (/api/v1/platform/*).
 * Hanya user dengan role PLATFORM_ADMIN yang boleh lewat.
 */
class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isPlatformAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses khusus administrator platform.',
                'error_code' => 'PLATFORM_ADMIN_ONLY',
            ], 403);
        }

        return $next($request);
    }
}
