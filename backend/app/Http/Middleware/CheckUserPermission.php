<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckUserPermission
{
    /**
     * Cukup SATU dari daftar permission yang diberikan (logika OR).
     * Contoh pemakaian: CheckUserPermission:warehouse:view,inventory:view
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan login untuk melanjutkan.',
                'error_code' => 'UNAUTHENTICATED',
            ], 401);
        }

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            }
        }

        return response()->json([
            'success' => false,
            'message' => 'Anda tidak memiliki hak akses untuk melakukan tindakan ini.',
            'error_code' => 'FORBIDDEN',
            'required_permission' => $permissions[0],
        ], 403);
    }
}
