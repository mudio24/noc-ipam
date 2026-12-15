<?php

namespace App\Http\Controllers;

use App\Models\Subnet;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\IpMatcher;
use App\Support\PermissionRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $sessionCounts = DB::table('sessions')
            ->whereNotNull('user_id')
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $users = User::query()
            ->with('permissionTemplate:id,name')
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => $this->serializeUser($user, (int) ($sessionCounts[$user->id] ?? 0)));

        return response()->json(['users' => $users]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateUserPayload($request);
        $isAdmin = $validated['role'] === User::ROLE_ADMIN;

        $allowedIps = $this->parseAndValidateAllowedIps($validated['allowed_ips'] ?? []);

        $user = User::create([
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
            'role' => $validated['role'],
            'permission_template_id' => $isAdmin ? null : ($validated['permission_template_id'] ?? null),
            'permissions' => $isAdmin ? null : PermissionRegistry::normalize($validated['permissions'] ?? []),
            'access_scopes' => $isAdmin ? null : $this->sanitizeScopes($validated['access_scopes'] ?? null),
            'allowed_ips' => $isAdmin ? null : ($allowedIps === [] ? null : $allowedIps),
            'is_active' => $validated['is_active'] ?? true,
            'expires_at' => $isAdmin ? null : (! empty($validated['expires_at']) ? Carbon::parse($validated['expires_at']) : null),
            'must_change_password' => (bool) ($validated['must_change_password'] ?? false),
        ]);

        $user->load('permissionTemplate:id,name');

        ActivityLogger::record(
            module: 'user',
            action: 'created',
            description: "Membuat akun user baru {$user->name} (@{$user->username}) dengan role {$user->role}.",
            subjectType: 'User',
            subjectId: $user->id,
            subjectLabel: "@{$user->username}",
            severity: 'success',
            properties: [
                'role' => $user->role,
                'permissions_count' => count($user->resolvedPermissions()),
                'restricted_scope' => $user->hasRestrictedScope(),
            ],
            request: $request,
        );

        return response()->json([
            'message' => "User {$user->username} berhasil dibuat.",
            'user' => $this->serializeUser($user, 0),
        ], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $this->validateUserPayload($request, $user);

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
        $allowedIps = $this->parseAndValidateAllowedIps($validated['allowed_ips'] ?? []);

        $payload = [
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
            'email' => strtolower(trim($validated['email'])),
            'role' => $newRole,
            'permission_template_id' => $isAdmin ? null : ($validated['permission_template_id'] ?? null),
            'permissions' => $isAdmin ? null : PermissionRegistry::normalize($validated['permissions'] ?? []),
            'access_scopes' => $isAdmin ? null : $this->sanitizeScopes($validated['access_scopes'] ?? null),
            'allowed_ips' => $isAdmin ? null : ($allowedIps === [] ? null : $allowedIps),
            'is_active' => $newActive,
            'expires_at' => $isAdmin ? null : (! empty($validated['expires_at']) ? Carbon::parse($validated['expires_at']) : null),
            'must_change_password' => (bool) ($validated['must_change_password'] ?? false),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);
        $user->load('permissionTemplate:id,name');

        $sessionCount = (int) DB::table('sessions')->where('user_id', $user->id)->count();

        ActivityLogger::record(
            module: 'user',
            action: 'updated',
            description: "Memperbarui akun {$user->name} (@{$user->username}) — role {$user->role}, status ".($user->is_active ? 'Aktif' : 'Nonaktif').'.',
            subjectType: 'User',
            subjectId: $user->id,
            subjectLabel: "@{$user->username}",
            severity: 'info',
            properties: [
                'role' => $user->role,
                'is_active' => $user->is_active,
                'password_changed' => ! empty($validated['password']),
                'permissions_count' => count($user->resolvedPermissions()),
                'restricted_scope' => $user->hasRestrictedScope(),
            ],
            request: $request,
        );

        return response()->json([
            'message' => "User {$user->username} berhasil diperbarui.",
            'user' => $this->serializeUser($user, $sessionCount),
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
        $userName = $user->name;
        $userId = $user->id;
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->delete();

        ActivityLogger::record(
            module: 'user',
            action: 'deleted',
            description: "Menghapus akun user {$userName} (@{$username}).",
            subjectType: 'User',
            subjectId: $userId,
            subjectLabel: "@{$username}",
            severity: 'danger',
            request: $request,
        );

        return response()->json([
            'message' => "User {$username} telah dihapus.",
        ]);
    }

    public function revokeSessions(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Gunakan tombol Logout untuk keluar dari sesi Anda sendiri.'], 422);
        }

        $deleted = DB::table('sessions')->where('user_id', $user->id)->delete();

        ActivityLogger::record(
            module: 'user',
            action: 'sessions_revoked',
            description: "Memutus sesi aktif user @{$user->username} ({$deleted} sesi dihentikan).",
            subjectType: 'User',
            subjectId: $user->id,
            subjectLabel: "@{$user->username}",
            severity: 'warning',
            properties: ['revoked_sessions' => $deleted],
            request: $request,
        );

        return response()->json([
            'message' => $deleted > 0
                ? "Sesi aktif user {$user->username} berhasil diputus ({$deleted} sesi)."
                : "User {$user->username} tidak memiliki sesi aktif.",
            'active_sessions_count' => 0,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUserPayload(Request $request, ?User $editingUser = null): array
    {
        $permissionKeys = PermissionRegistry::allKeys();
        $usernameRule = Rule::unique('users', 'username');
        $emailRule = Rule::unique('users', 'email');

        if ($editingUser !== null) {
            $usernameRule->ignore($editingUser->id);
            $emailRule->ignore($editingUser->id);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', $usernameRule],
            'email' => ['required', 'email', 'max:150', $emailRule],
            'password' => [$editingUser ? 'nullable' : 'required', 'string', 'min:6', 'confirmed'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
            'permission_template_id' => ['nullable', 'integer', 'exists:permission_templates,id'],
            'is_active' => ['boolean'],
            'expires_at' => ['nullable', 'date'],
            'must_change_password' => ['boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($permissionKeys)],
            'access_scopes' => ['nullable', 'array'],
            'access_scopes.categories' => ['nullable', 'array'],
            'access_scopes.categories.*' => ['string', Rule::in(Subnet::CATEGORIES)],
            'access_scopes.nodes' => ['nullable', 'array'],
            'access_scopes.nodes.*' => ['string', 'max:150'],
            'access_scopes.subnet_ids' => ['nullable', 'array'],
            'access_scopes.subnet_ids.*' => ['integer'],
            'allowed_ips' => ['nullable', 'array'],
            'allowed_ips.*' => ['string', 'max:64'],
        ], [
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip (-), dan garis bawah (_).',
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);
    }

    /**
     * @param  array<int, string>  $rules
     * @return list<string>
     */
    private function parseAndValidateAllowedIps(array $rules): array
    {
        $cleaned = [];
        foreach ($rules as $rule) {
            $trimmed = trim((string) $rule);
            if ($trimmed === '') {
                continue;
            }
            if (! IpMatcher::isValidRule($trimmed)) {
                abort(422, "Format IP/CIDR whitelist tidak valid: {$trimmed}");
            }
            $cleaned[] = $trimmed;
        }

        return array_values(array_unique($cleaned));
    }

    /**
     * @param  array<string, mixed>|null  $scopes
     * @return array{categories: list<string>, nodes: list<string>, subnet_ids: list<int>}|null
     */
    private function sanitizeScopes(?array $scopes): ?array
    {
        if (! is_array($scopes)) {
            return null;
        }

        $categories = array_values(array_unique(array_filter(
            array_map('strval', $scopes['categories'] ?? []),
            fn (string $v): bool => trim($v) !== ''
        )));
        $nodes = array_values(array_unique(array_filter(
            array_map('strval', $scopes['nodes'] ?? []),
            fn (string $v): bool => trim($v) !== ''
        )));
        $subnetIds = array_values(array_unique(array_filter(
            array_map('intval', $scopes['subnet_ids'] ?? []),
            fn (int $v): bool => $v > 0
        )));

        if ($categories === [] && $nodes === [] && $subnetIds === []) {
            return null;
        }

        return [
            'categories' => $categories,
            'nodes' => $nodes,
            'subnet_ids' => $subnetIds,
        ];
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
    private function serializeUser(User $user, int $activeSessionsCount = 0): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'role_label' => $user->roleLabel(),
            'permission_template_id' => $user->permission_template_id,
            'permission_template_name' => $user->permissionTemplate?->name,
            'permissions' => $user->isAdmin() ? PermissionRegistry::allKeys() : PermissionRegistry::normalize($user->permissions ?? []),
            'resolved_permissions' => $user->resolvedPermissions(),
            'access_scopes' => $user->normalizedScopes(),
            'has_restricted_scope' => $user->hasRestrictedScope(),
            'allowed_ips' => $user->allowed_ips ?? [],
            'is_active' => (bool) $user->is_active,
            'is_expired' => $user->isExpired(),
            'expires_at' => $user->expires_at?->timezone($tz)->format('d M Y H:i'),
            'expires_at_input' => $user->expires_at?->timezone($tz)->format('Y-m-d\TH:i') ?? '',
            'must_change_password' => (bool) $user->must_change_password,
            'active_sessions_count' => $activeSessionsCount,
            'last_login_at' => $user->last_login_at?->timezone($tz)->format('d M Y H:i'),
            'created_at' => $user->created_at?->timezone($tz)->format('d M Y'),
        ];
    }
}
