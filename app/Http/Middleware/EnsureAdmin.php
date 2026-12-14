<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Akses ditolak. Hanya Administrator yang memiliki otoritas ini.',
                ], 403);
            }

            abort(403, 'Akses ditolak. Hanya Administrator yang memiliki otoritas ini.');
        }

        return $next($request);
    }
}
