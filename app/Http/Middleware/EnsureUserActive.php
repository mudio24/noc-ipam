<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $blockReason = null;

        if (! $user->is_active) {
            $blockReason = 'Akun Anda dinonaktifkan oleh Administrator.';
        } elseif ($user->isExpired()) {
            $blockReason = 'Masa berlaku akun Anda telah berakhir. Hubungi Administrator.';
        } elseif (! $user->isIpAllowed($request->ip())) {
            $blockReason = "Akses ditolak: IP Anda ({$request->ip()}) tidak termasuk dalam whitelist akun.";
        }

        if ($blockReason !== null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => $blockReason], 403);
            }

            return redirect()->route('login')->withErrors(['login' => $blockReason]);
        }

        if (
            $user->must_change_password
            && $request->expectsJson()
            && ! $request->routeIs('profile.password')
            && ! $request->routeIs('logout')
        ) {
            return response()->json([
                'message' => 'Anda wajib mengganti password terlebih dahulu sebelum melanjutkan.',
                'must_change_password' => true,
            ], 403);
        }

        return $next($request);
    }
}
