<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckActiveOutlet
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan login untuk melanjutkan.',
            ], 401);
        }

        // Outlet ID can be passed in Header X-Outlet-ID or route/query/body parameter outlet_id
        $outletId = $request->header('X-Outlet-ID')
            ?? $request->route('outlet_id')
            ?? $request->input('outlet_id');

        if ($outletId && ! $user->canAccessOutlet((int) $outletId)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses ke data cabang/outlet ini.',
                'error_code' => 'OUTLET_ACCESS_DENIED',
            ], 403);
        }

        return $next($request);
    }
}
