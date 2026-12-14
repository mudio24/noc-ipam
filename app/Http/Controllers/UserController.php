<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::query()
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => $this->serializeUser($user));

        return response()->json(['users' => $users]);
    }

    public function store(Request $request): JsonResponse
    {
        $permissionKeys = array_keys(User::PERMISSION_LABELS);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('users', 'username')],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
            'is_active' => ['boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($permissionKeys)],
        ], [
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip (-), dan garis bawah (_).',
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $isAdmin = $validated['role'] === User::ROLE_ADMIN;

        $user = User::create([
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
            'role' => $validated['role'],
            'permissions' => $isAdmin
                ? null
                : array_values(array_unique($validated['permissions'] ?? [])),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => "User {$user->username} berhasil dibuat.",
            'user' => $this->serializeUser($user),
        ], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $permissionKeys = array_keys(User::PERMISSION_LABELS);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
            'is_active' => ['boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($permissionKeys)],
        ], [
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip (-), dan garis bawah (_).',
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $newRole = $validated['role'];
        $newActive = array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $user->is_active;

        if ($user->id === $request->user()->id) {
            if ($newRole !== User::ROLE_ADMIN) {
                return response()->json(['message' => 'Anda tidak dapat menurunkan role akun Anda sendiri.'], 422);
            }
            if (! $newActive) {
                return response()->json(['message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.'], 422);
            }
        }

        if ($user->isAdmin() && $user->is_active && ($newRole !== User::ROLE_ADMIN || ! $newActive)) {
            if (! $this->hasOtherActiveAdmin($user)) {
                return response()->json(['message' => 'Minimal harus ada 1 akun Admin yang aktif.'], 422);
            }
        }

        $isAdmin = $newRole === User::ROLE_ADMIN;

        $payload = [
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
            'email' => strtolower(trim($validated['email'])),
            'role' => $newRole,
            'permissions' => $isAdmin
                ? null
                : array_values(array_unique($validated['permissions'] ?? [])),
            'is_active' => $newActive,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);

        return response()->json([
            'message' => "User {$user->username} berhasil diperbarui.",
            'user' => $this->serializeUser($user->fresh()),
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Anda tidak dapat menghapus akun Anda sendiri.'], 422);
        }

        if ($user->isAdmin() && $user->is_active && ! $this->hasOtherActiveAdmin($user)) {
            return response()->json(['message' => 'Minimal harus ada 1 akun Admin yang aktif.'], 422);
        }

        $username = $user->username;
        $user->delete();

        return response()->json([
            'message' => "User {$username} telah dihapus.",
        ]);
    }

    private function hasOtherActiveAdmin(User $excludedUser): bool
    {
        return User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->where('id', '!=', $excludedUser->id)
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'role_label' => $user->roleLabel(),
            'permissions' => $user->isAdmin() ? array_keys(User::PERMISSION_LABELS) : ($user->permissions ?? []),
            'resolved_permissions' => $user->resolvedPermissions(),
            'is_active' => $user->is_active,
            'last_login_at' => $user->last_login_at?->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d M Y H:i'),
            'created_at' => $user->created_at?->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d M Y'),
        ];
    }
}
