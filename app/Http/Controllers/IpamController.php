<?php

namespace App\Http\Controllers;

use App\Models\IpHost;
use App\Models\Subnet;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\PermissionRegistry;
use Database\Seeders\TopologySeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IpamController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $initialData = [
            'subnets' => $user->hasPermission('subnets.view') ? $this->loadAllSubnets($user) : [],
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
                'role_label' => $user->roleLabel(),
                'is_admin' => $user->isAdmin(),
                'permissions' => $user->resolvedPermissions(),
                'access_scopes' => $user->normalizedScopes(),
                'has_restricted_scope' => $user->hasRestrictedScope(),
                'must_change_password' => (bool) $user->must_change_password,
            ],
            'permissionGroups' => PermissionRegistry::groups(),
            'permissionShortLabels' => PermissionRegistry::shortLabels(),
            'defaultNocPermissions' => PermissionRegistry::defaultNocPermissions(),
            'categories' => Subnet::CATEGORIES,
            'statuses' => IpHost::STATUSES,
            'scopeOptions' => $user->isAdmin() ? $this->buildScopeOptions() : null,
            'lastSaved' => now()->timezone('Asia/Jakarta')->format('H:i:s'),
        ];

        return view('dashboard', [
            'initialData' => $initialData,
        ]);
    }

    public function state(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->requirePermission($request, 'subnets.view');

        return response()->json([
            'subnets' => $this->loadAllSubnets($user),
            'lastSaved' => now()->timezone('Asia/Jakarta')->format('H:i:s'),
        ]);
    }

    public function storeSubnet(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'subnets.create');

        $validated = $this->validateSubnet($request);
        $user = $request->user();

        $category = $validated['category'];
        $node = trim($validated['node']);

        if (! $user->canCreateSubnetWith($category, $node)) {
            abort(403, 'Anda tidak memiliki izin menambah subnet di luar ruang lingkup (scope) kategori/POP akun Anda.');
        }

        $subnet = Subnet::create([
            'vlan' => trim($validated['vlan']),
            'cidr' => trim($validated['cidr']),
            'category' => $category,
            'node' => $node,
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'sort_order' => ((int) Subnet::query()->max('sort_order')) + 1,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        $subnet->load('hosts');

        ActivityLogger::record(
            module: 'subnet',
            action: 'created',
            description: "Menambahkan subnet {$subnet->vlan} ({$subnet->cidr}) pada {$subnet->node}.",
            subjectType: 'Subnet',
            subjectId: $subnet->id,
            subjectLabel: "{$subnet->vlan} ({$subnet->cidr})",
            severity: 'success',
            properties: [
                'category' => $subnet->category,
                'node' => $subnet->node,
            ],
            request: $request,
        );

        return response()->json([
            'message' => "Subnet {$subnet->vlan} ditambahkan",
            'subnet' => $this->serializeSubnet($subnet, $user->hasPermission('hosts.view')),
        ], 201);
    }

    public function updateSubnet(Request $request, Subnet $subnet): JsonResponse
    {
        $this->requirePermission($request, 'subnets.update');
        $this->requireSubnetScope($request, $subnet);

        $validated = $this->validateSubnet($request);
        $user = $request->user();

        $newCategory = $validated['category'];
        $newNode = trim($validated['node']);
        if ($user->hasRestrictedScope() && ! $user->canCreateSubnetWith($newCategory, $newNode) && ! in_array($subnet->id, $user->normalizedScopes()['subnet_ids'] ?? [], true)) {
            abort(403, 'Perubahan kategori/POP keluar dari ruang lingkup (scope) akun Anda.');
        }

        $before = $subnet->only(['vlan', 'cidr', 'category', 'node', 'description']);

        $subnet->update([
            'vlan' => trim($validated['vlan']),
            'cidr' => trim($validated['cidr']),
            'category' => $newCategory,
            'node' => $newNode,
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'updated_by' => $user->id,
        ]);

        $subnet->load('hosts');

        ActivityLogger::record(
            module: 'subnet',
            action: 'updated',
            description: "Memperbarui subnet {$subnet->vlan} ({$subnet->cidr}).",
            subjectType: 'Subnet',
            subjectId: $subnet->id,
            subjectLabel: "{$subnet->vlan} ({$subnet->cidr})",
            severity: 'info',
            properties: [
                'before' => $before,
                'after' => $subnet->only(['vlan', 'cidr', 'category', 'node', 'description']),
            ],
            request: $request,
        );

        return response()->json([
            'message' => "Subnet {$subnet->vlan} diperbarui",
            'subnet' => $this->serializeSubnet($subnet, $user->hasPermission('hosts.view')),
        ]);
    }

    public function destroySubnet(Request $request, Subnet $subnet): JsonResponse
    {
        $this->requirePermission($request, 'subnets.delete');
        $this->requireSubnetScope($request, $subnet);

        $vlan = $subnet->vlan;
        $cidr = $subnet->cidr;
        $subnetId = $subnet->id;
        $hostsCount = $subnet->hosts()->count();
        $subnet->delete();

        ActivityLogger::record(
            module: 'subnet',
            action: 'deleted',
            description: "Menghapus subnet {$vlan} ({$cidr}) beserta {$hostsCount} IP host di dalamnya.",
            subjectType: 'Subnet',
            subjectId: $subnetId,
            subjectLabel: "{$vlan} ({$cidr})",
            severity: 'danger',
            properties: ['deleted_hosts_count' => $hostsCount],
            request: $request,
        );

        return response()->json([
            'message' => "Subnet {$vlan} telah dihapus",
        ]);
    }

    public function storeHost(Request $request, Subnet $subnet): JsonResponse
    {
        $this->requirePermission($request, 'hosts.create');
        $this->requireSubnetScope($request, $subnet);

        $validated = $this->validateHost($request);
        $userId = $request->user()->id;

        $host = $subnet->hosts()->create([
            'ip' => trim($validated['ip']),
            'device' => trim($validated['device']),
            'iface' => isset($validated['iface']) ? trim((string) $validated['iface']) : null,
            'status' => $validated['status'],
            'note' => isset($validated['note']) ? trim((string) $validated['note']) : null,
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        ActivityLogger::record(
            module: 'host',
            action: 'created',
            description: "Menambahkan IP host {$host->ip} ({$host->device}) pada {$subnet->vlan}.",
            subjectType: 'IpHost',
            subjectId: $host->id,
            subjectLabel: "{$host->ip} ({$host->device})",
            severity: 'success',
            properties: [
                'subnet' => "{$subnet->vlan} ({$subnet->cidr})",
                'status' => $host->status,
                'iface' => $host->iface,
            ],
            request: $request,
        );

        return response()->json([
            'message' => "IP {$host->ip} ditambahkan",
            'host' => $this->serializeHost($host),
        ], 201);
    }

    public function updateHost(Request $request, IpHost $host): JsonResponse
    {
        $this->requirePermission($request, 'hosts.update');
        $this->requireSubnetScope($request, $host->subnet);

        $validated = $this->validateHost($request);

        $before = $host->only(['ip', 'device', 'iface', 'status', 'note']);

        $host->update([
            'ip' => trim($validated['ip']),
            'device' => trim($validated['device']),
            'iface' => isset($validated['iface']) ? trim((string) $validated['iface']) : null,
            'status' => $validated['status'],
            'note' => isset($validated['note']) ? trim((string) $validated['note']) : null,
            'updated_by' => $request->user()->id,
        ]);

        $fresh = $host->fresh();

        ActivityLogger::record(
            module: 'host',
            action: 'updated',
            description: "Memperbarui IP host {$fresh->ip} ({$fresh->device}).",
            subjectType: 'IpHost',
            subjectId: $fresh->id,
            subjectLabel: "{$fresh->ip} ({$fresh->device})",
            severity: 'info',
            properties: [
                'before' => $before,
                'after' => $fresh->only(['ip', 'device', 'iface', 'status', 'note']),
            ],
            request: $request,
        );

        return response()->json([
            'message' => "IP {$fresh->ip} diperbarui",
            'host' => $this->serializeHost($fresh),
        ]);
    }

    public function destroyHost(Request $request, IpHost $host): JsonResponse
    {
        $this->requirePermission($request, 'hosts.delete');
        $this->requireSubnetScope($request, $host->subnet);

        $hostId = $host->id;
        $ip = $host->ip;
        $device = $host->device;
        $vlan = $host->subnet?->vlan;
        $host->delete();

        ActivityLogger::record(
            module: 'host',
            action: 'deleted',
            description: "Menghapus entri IP host {$ip} ({$device})".($vlan ? " dari {$vlan}." : '.'),
            subjectType: 'IpHost',
            subjectId: $hostId,
            subjectLabel: "{$ip} ({$device})",
            severity: 'danger',
            request: $request,
        );

        return response()->json([
            'message' => 'Entri IP dihapus',
        ]);
    }

    public function cycleHostStatus(Request $request, IpHost $host): JsonResponse
    {
        $this->requirePermission($request, 'hosts.cycle_status');
        $this->requireSubnetScope($request, $host->subnet);

        $order = IpHost::STATUSES;
        $currentIndex = array_search($host->status, $order, true);
        $nextStatus = $order[$currentIndex === false ? 0 : (($currentIndex + 1) % count($order))];

        $oldStatus = $host->status;
        $host->update([
            'status' => $nextStatus,
            'updated_by' => $request->user()->id,
        ]);

        ActivityLogger::record(
            module: 'host',
            action: 'status_cycled',
            description: "Mengubah status IP {$host->ip} ({$host->device}) dari {$oldStatus} ke {$nextStatus}.",
            subjectType: 'IpHost',
            subjectId: $host->id,
            subjectLabel: "{$host->ip} ({$host->device})",
            severity: 'info',
            properties: ['from' => $oldStatus, 'to' => $nextStatus],
            request: $request,
        );

        return response()->json([
            'message' => "Status {$host->ip} diubah ke {$nextStatus}",
            'host' => $this->serializeHost($host->fresh()),
        ]);
    }

    public function importJson(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'data.import');

        $user = $request->user();
        if ($user->hasRestrictedScope()) {
            abort(403, 'Import JSON menyeluruh tidak diizinkan untuk akun dengan ruang lingkup (scope) terbatas.');
        }

        $validated = $request->validate([
            'subnets' => ['required', 'array', 'min:1'],
            'subnets.*.vlan' => ['required', 'string', 'max:100'],
            'subnets.*.cidr' => ['required', 'string', 'max:100'],
            'subnets.*.category' => ['nullable', 'string', Rule::in(Subnet::CATEGORIES)],
            'subnets.*.node' => ['required', 'string', 'max:150'],
            'subnets.*.description' => ['nullable', 'string', 'max:1000'],
            'subnets.*.hosts' => ['nullable', 'array'],
            'subnets.*.hosts.*.ip' => ['required', 'string', 'max:100'],
            'subnets.*.hosts.*.device' => ['required', 'string', 'max:150'],
            'subnets.*.hosts.*.iface' => ['nullable', 'string', 'max:100'],
            'subnets.*.hosts.*.status' => ['nullable', 'string', Rule::in(IpHost::STATUSES)],
            'subnets.*.hosts.*.note' => ['nullable', 'string', 'max:1000'],
        ]);

        $userId = $user->id;

        DB::transaction(function () use ($validated, $userId): void {
            Subnet::query()->delete();

            foreach ($validated['subnets'] as $index => $item) {
                $subnet = Subnet::create([
                    'vlan' => trim($item['vlan']),
                    'cidr' => trim($item['cidr']),
                    'category' => $item['category'] ?? 'Management',
                    'node' => trim($item['node']),
                    'description' => isset($item['description']) ? trim((string) $item['description']) : null,
                    'sort_order' => $index + 1,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);

                foreach ($item['hosts'] ?? [] as $hostItem) {
                    $subnet->hosts()->create([
                        'ip' => trim($hostItem['ip']),
                        'device' => trim($hostItem['device']),
                        'iface' => isset($hostItem['iface']) ? trim((string) $hostItem['iface']) : null,
                        'status' => $hostItem['status'] ?? 'Active',
                        'note' => isset($hostItem['note']) ? trim((string) $hostItem['note']) : null,
                        'created_by' => $userId,
                        'updated_by' => $userId,
                    ]);
                }
            }
        });

        $subnets = $this->loadAllSubnets($user);

        ActivityLogger::record(
            module: 'data',
            action: 'imported',
            description: 'Mengimpor backup JSON ('.count($subnets).' subnet menggantikan data sebelumnya).',
            subjectType: 'Subnet',
            subjectLabel: count($subnets).' Subnet',
            severity: 'warning',
            properties: ['subnets_count' => count($subnets)],
            request: $request,
        );

        return response()->json([
            'message' => 'Berhasil import '.count($subnets).' subnet dari JSON',
            'subnets' => $subnets,
            'lastSaved' => now()->timezone('Asia/Jakarta')->format('H:i:s'),
        ]);
    }

    public function resetDefault(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'data.reset_default');

        $user = $request->user();
        if ($user->hasRestrictedScope()) {
            abort(403, 'Reset topologi menyeluruh tidak diizinkan untuk akun dengan ruang lingkup (scope) terbatas.');
        }

        TopologySeeder::seedFresh($user->id);

        ActivityLogger::record(
            module: 'data',
            action: 'reset_default',
            description: 'Mengembalikan seluruh topologi IPAM ke data baseline default ISP.',
            subjectType: 'Topology',
            subjectLabel: 'Topologi Awal ISP',
            severity: 'warning',
            request: $request,
        );

        return response()->json([
            'message' => 'Data dikembalikan ke topologi awal ISP',
            'subnets' => $this->loadAllSubnets($user),
            'lastSaved' => now()->timezone('Asia/Jakarta')->format('H:i:s'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSubnet(Request $request): array
    {
        return $request->validate([
            'vlan' => ['required', 'string', 'max:100'],
            'cidr' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(Subnet::CATEGORIES)],
            'node' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateHost(Request $request): array
    {
        return $request->validate([
            'ip' => ['required', 'string', 'max:100'],
            'device' => ['required', 'string', 'max:150'],
            'iface' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(IpHost::STATUSES)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    private function requirePermission(Request $request, string $permission): void
    {
        if (! $request->user() || ! $request->user()->hasPermission($permission)) {
            abort(403, 'Anda tidak memiliki izin untuk aksi ini.');
        }
    }

    private function requireSubnetScope(Request $request, ?Subnet $subnet): void
    {
        if (! $subnet || ! $request->user()->canAccessSubnet($subnet)) {
            abort(403, 'Subnet ini berada di luar ruang lingkup (scope) akses akun Anda.');
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadAllSubnets(User $user): array
    {
        $canViewHosts = $user->hasPermission('hosts.view');

        $query = Subnet::query()
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($canViewHosts) {
            $query->with('hosts');
        }

        $user->scopeSubnetsQuery($query);

        return $query
            ->get()
            ->map(fn (Subnet $subnet): array => $this->serializeSubnet($subnet, $canViewHosts))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildScopeOptions(): array
    {
        $subnets = Subnet::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'vlan', 'cidr', 'category', 'node']);

        return [
            'categories' => Subnet::CATEGORIES,
            'nodes' => $subnets->pluck('node')->filter()->unique()->values()->all(),
            'subnets' => $subnets->map(fn (Subnet $s): array => [
                'id' => $s->id,
                'vlan' => $s->vlan,
                'cidr' => $s->cidr,
                'node' => $s->node,
                'category' => $s->category,
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSubnet(Subnet $subnet, bool $includeHosts = true): array
    {
        return [
            'id' => $subnet->id,
            'vlan' => $subnet->vlan,
            'cidr' => $subnet->cidr,
            'category' => $subnet->category,
            'node' => $subnet->node,
            'description' => $subnet->description ?? '',
            'hosts' => $includeHosts
                ? $subnet->hosts->map(fn (IpHost $host): array => $this->serializeHost($host))->all()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeHost(IpHost $host): array
    {
        return [
            'id' => $host->id,
            'subnet_id' => $host->subnet_id,
            'ip' => $host->ip,
            'device' => $host->device,
            'iface' => $host->iface ?? '',
            'status' => $host->status,
            'note' => $host->note ?? '',
        ];
    }
}
