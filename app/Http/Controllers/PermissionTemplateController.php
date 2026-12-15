<?php

namespace App\Http\Controllers;

use App\Models\PermissionTemplate;
use App\Models\Subnet;
use App\Support\ActivityLogger;
use App\Support\PermissionRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PermissionTemplateController extends Controller
{
    public function index(): JsonResponse
    {
        $templates = PermissionTemplate::query()
            ->withCount('users')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get()
            ->map(fn (PermissionTemplate $template): array => $this->serializeTemplate($template));

        return response()->json(['templates' => $templates]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateTemplate($request);

        $baseSlug = Str::slug($validated['name']) ?: 'template';
        $slug = $baseSlug;
        $counter = 2;
        while (PermissionTemplate::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $template = PermissionTemplate::create([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'permissions' => PermissionRegistry::normalize($validated['permissions'] ?? []),
            'access_scopes' => $this->sanitizeScopes($validated['access_scopes'] ?? null),
            'is_system' => false,
            'created_by' => $request->user()->id,
        ]);

        $template->loadCount('users');

        ActivityLogger::record(
            module: 'template',
            action: 'created',
            description: "Membuat template kredensial '{$template->name}' (".count($template->permissions ?? []).' izin).',
            subjectType: 'PermissionTemplate',
            subjectId: $template->id,
            subjectLabel: $template->name,
            severity: 'success',
            request: $request,
        );

        return response()->json([
            'message' => "Template '{$template->name}' berhasil dibuat.",
            'template' => $this->serializeTemplate($template),
        ], 201);
    }

    public function update(Request $request, PermissionTemplate $permissionTemplate): JsonResponse
    {
        $validated = $this->validateTemplate($request);

        $permissionTemplate->update([
            'name' => trim($validated['name']),
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'permissions' => PermissionRegistry::normalize($validated['permissions'] ?? []),
            'access_scopes' => $this->sanitizeScopes($validated['access_scopes'] ?? null),
        ]);

        $permissionTemplate->loadCount('users');

        ActivityLogger::record(
            module: 'template',
            action: 'updated',
            description: "Memperbarui template kredensial '{$permissionTemplate->name}' (".count($permissionTemplate->permissions ?? []).' izin).',
            subjectType: 'PermissionTemplate',
            subjectId: $permissionTemplate->id,
            subjectLabel: $permissionTemplate->name,
            severity: 'info',
            request: $request,
        );

        return response()->json([
            'message' => "Template '{$permissionTemplate->name}' berhasil diperbarui.",
            'template' => $this->serializeTemplate($permissionTemplate),
        ]);
    }

    public function destroy(PermissionTemplate $permissionTemplate): JsonResponse
    {
        if ($permissionTemplate->is_system) {
            return response()->json([
                'message' => 'Template bawaan sistem tidak dapat dihapus, namun Anda dapat mengedit isinya.',
            ], 422);
        }

        $name = $permissionTemplate->name;
        $tplId = $permissionTemplate->id;
        $permissionTemplate->delete();

        ActivityLogger::record(
            module: 'template',
            action: 'deleted',
            description: "Menghapus template kredensial '{$name}'.",
            subjectType: 'PermissionTemplate',
            subjectId: $tplId,
            subjectLabel: $name,
            severity: 'danger',
        );

        return response()->json([
            'message' => "Template '{$name}' telah dihapus.",
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTemplate(Request $request): array
    {
        $permissionKeys = PermissionRegistry::allKeys();

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array'],
            'permissions.*' => ['string', Rule::in($permissionKeys)],
            'access_scopes' => ['nullable', 'array'],
            'access_scopes.categories' => ['nullable', 'array'],
            'access_scopes.categories.*' => ['string', Rule::in(Subnet::CATEGORIES)],
            'access_scopes.nodes' => ['nullable', 'array'],
            'access_scopes.nodes.*' => ['string', 'max:150'],
            'access_scopes.subnet_ids' => ['nullable', 'array'],
            'access_scopes.subnet_ids.*' => ['integer'],
        ]);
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

    /**
     * @return array<string, mixed>
     */
    private function serializeTemplate(PermissionTemplate $template): array
    {
        return [
            'id' => $template->id,
            'name' => $template->name,
            'slug' => $template->slug,
            'description' => $template->description ?? '',
            'permissions' => PermissionRegistry::normalize($template->permissions ?? []),
            'access_scopes' => $template->access_scopes,
            'is_system' => (bool) $template->is_system,
            'users_count' => (int) ($template->users_count ?? 0),
        ];
    }
}
