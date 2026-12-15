<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginValue = trim($credentials['login']);

        $user = User::query()
            ->where('email', $loginValue)
            ->orWhere('username', $loginValue)
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            ActivityLogger::record(
                module: 'auth',
                action: 'login_failed',
                description: "Percobaan login gagal untuk identitas '{$loginValue}' (kredensial tidak sesuai).",
                subjectType: 'User',
                subjectId: $user?->id,
                subjectLabel: $loginValue,
                severity: 'warning',
                properties: ['reason' => 'invalid_credentials', 'login_input' => $loginValue],
                actor: $user,
                request: $request,
            );

            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Username/email atau password tidak sesuai.']);
        }

        if (! $user->is_active) {
            ActivityLogger::record(
                module: 'auth',
                action: 'login_blocked',
                description: "Login ditolak untuk @{$user->username}: akun sedang dinonaktifkan.",
                subjectType: 'User',
                subjectId: $user->id,
                subjectLabel: "@{$user->username}",
                severity: 'warning',
                properties: ['reason' => 'inactive'],
                actor: $user,
                request: $request,
            );

            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Akun Anda sedang dinonaktifkan oleh Administrator.']);
        }

        if ($user->isExpired()) {
            ActivityLogger::record(
                module: 'auth',
                action: 'login_blocked',
                description: "Login ditolak untuk @{$user->username}: masa berlaku akun telah habis.",
                subjectType: 'User',
                subjectId: $user->id,
                subjectLabel: "@{$user->username}",
                severity: 'warning',
                properties: ['reason' => 'expired'],
                actor: $user,
                request: $request,
            );

            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Masa berlaku akun Anda telah berakhir. Hubungi Administrator.']);
        }

        if (! $user->isIpAllowed($request->ip())) {
            ActivityLogger::record(
                module: 'auth',
                action: 'login_blocked',
                description: "Login ditolak untuk @{$user->username}: IP {$request->ip()} tidak ada di whitelist.",
                subjectType: 'User',
                subjectId: $user->id,
                subjectLabel: "@{$user->username}",
                severity: 'danger',
                properties: ['reason' => 'ip_not_allowed', 'allowed_ips' => $user->allowed_ips],
                actor: $user,
                request: $request,
            );

            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => "Akses ditolak: IP Anda ({$request->ip()}) tidak diizinkan untuk akun ini."]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        ActivityLogger::record(
            module: 'auth',
            action: 'login',
            description: "{$user->name} (@{$user->username}) berhasil masuk ke dashboard.",
            subjectType: 'User',
            subjectId: $user->id,
            subjectLabel: "@{$user->username}",
            severity: 'success',
            actor: $user,
            request: $request,
        );

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            ActivityLogger::record(
                module: 'auth',
                action: 'logout',
                description: "{$user->name} (@{$user->username}) keluar dari sesi dashboard.",
                subjectType: 'User',
                subjectId: $user->id,
                subjectLabel: "@{$user->username}",
                severity: 'info',
                actor: $user,
                request: $request,
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Password saat ini tidak cocok.',
                'errors' => ['current_password' => ['Password saat ini tidak cocok.']],
            ], 422);
        }

        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
        ]);

        ActivityLogger::record(
            module: 'auth',
            action: 'password_changed',
            description: "{$user->name} (@{$user->username}) memperbarui password akun sendiri.",
            subjectType: 'User',
            subjectId: $user->id,
            subjectLabel: "@{$user->username}",
            severity: 'info',
            actor: $user,
            request: $request,
        );

        return response()->json([
            'message' => 'Password berhasil diperbarui.',
            'must_change_password' => false,
        ]);
    }
}
