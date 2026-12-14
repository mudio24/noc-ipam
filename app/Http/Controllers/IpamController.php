<?php

namespace App\Http\Controllers;

use App\Models\IpHost;
use App\Models\Subnet;
use App\Models\User;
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
            'subnets' => $this->loadAllSubnets(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
                'role_label' => $user->roleLabel(),
                'is_admin' => $user->isAdmin(),
                'permissions' => $user->resolvedPermissions(),
            ],
            'permissionCatalog' => User::PERMISSION_LABELS,
            'defaultNocPermissions' => User::DEFAULT_NOC_PERMISSIONS,
            'categories' => Subnet::CATEGORIES,
            'statuses' => IpHost::STATUSES,
            'lastSaved' => now()->timezone('Asia/Jakarta')->format('H:i:s'),
        ];

        return view('dashboard', [
            'initialData' => $initialData,
        ]);
    }

    public function state(): JsonResponse
    {
        return response()->json([
            'subnets' => $this->loadAllSubnets(),
            'lastSaved' => now()->timezone('Asia/Jakarta')->format('H:i:s'),
        ]);
    }

    public function storeSubnet(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'manage_subnets');

        $validated = $this->validateSubnet($request);
        $userId = $request->user()->id;

        $subnet = Subnet::create([
            'vlan' => trim($validated['vlan']),
            'cidr' => trim($validated['cidr']),
            'category' => $validated['category'],
            'node' => trim($validated['node']),
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'sort_order' => ((int) Subnet::query()->max('sort_order')) + 1,
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        $subnet->load('hosts');

        return response()->json([
            'message' => "Subnet {$subnet->vlan} ditambahkan",
            'subnet' => $this->serializeSubnet($subnet),
        ], 201);
    }

    public function updateSubnet(Request $request, Subnet $subnet): JsonResponse
    {
        $this->requirePermission($request, 'manage_subnets');

        $validated = $this->validateSubnet($request);

        $subnet->update([
            'vlan' => trim($validated['vlan']),
            'cidr' => trim($validated['cidr']),
            'category' => $validated['category'],
            'node' => trim($validated['node']),
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'updated_by' => $request->user()->id,
        ]);

        $subnet->load('hosts');

        return response()->json([
            'message' => "Subnet {$subnet->vlan} diperbarui",
            'subnet' => $this->serializeSubnet($subnet),
        ]);
    }

    public function destroySubnet(Request $request, Subnet $subnet): JsonResponse
    {
        $this->requirePermission($request, 'manage_subnets');

        $vlan = $subnet->vlan;
        $subnet->delete();

        return response()->json([
            'message' => "Subnet {$vlan} telah dihapus",
        ]);
    }

    public function storeHost(Request $request, Subnet $subnet): JsonResponse
    {
        $this->requirePermission($request, 'manage_hosts');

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

        return response()->json([
            'message' => "IP {$host->ip} ditambahkan",
            'host' => $this->serializeHost($host),
        ], 201);
    }

    public function updateHost(Request $request, IpHost $host): JsonResponse
    {
        $this->requirePermission($request, 'manage_hosts');

        $validated = $this->validateHost($request);

        $host->update([
            'ip' => trim($validated['ip']),
            'device' => trim($validated['device']),
            'iface' => isset($validated['iface']) ? trim((string) $validated['iface']) : null,
            'status' => $validated['status'],
            'note' => isset($validated['note']) ? trim((string) $validated['note']) : null,
            'updated_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => "IP {$host->ip} diperbarui",
            'host' => $this->serializeHost($host->fresh()),
        ]);
    }

    public function destroyHost(Request $request, IpHost $host): JsonResponse
    {
        $this->requirePermission($request, 'manage_hosts');

        $host->delete();

        return response()->json([
            'message' => 'Entri IP dihapus',
        ]);
    }

    public function cycleHostStatus(Request $request, IpHost $host): JsonResponse
    {
        $this->requirePermission($request, 'manage_hosts');

        $order = IpHost::STATUSES;
        $currentIndex = array_search($host->status, $order, true);
        $nextStatus = $order[$currentIndex === false ? 0 : (($currentIndex + 1) % count($order))];

        $host->update([
            'status' => $nextStatus,
            'updated_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => "Status {$host->ip} diubah ke {$nextStatus}",
            'host' => $this->serializeHost($host->fresh()),
        ]);
    }

    public function importJson(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'import_export');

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

        $userId = $request->user()->id;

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

        $subnets = $this->loadAllSubnets();

        return response()->json([
            'message' => 'Berhasil import '.count($subnets).' subnet dari JSON',
            'subnets' => $subnets,
            'lastSaved' => now()->timezone('Asia/Jakarta')->format('H:i:s'),
        ]);
    }

    public function resetDefault(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'reset_default');

        TopologySeeder::seedFresh($request->user()->id);

        return response()->json([
            'message' => 'Data dikembalikan ke topologi awal ISP',
            'subnets' => $this->loadAllSubnets(),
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

    /**
     * @return list<array<string, mixed>>
     */
    private function loadAllSubnets(): array
    {
        return Subnet::query()
            ->with('hosts')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Subnet $subnet): array => $this->serializeSubnet($subnet))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSubnet(Subnet $subnet): array
    {
        return [
            'id' => $subnet->id,
            'vlan' => $subnet->vlan,
            'cidr' => $subnet->cidr,
            'category' => $subnet->category,
            'node' => $subnet->node,
            'description' => $subnet->description ?? '',
            'hosts' => $subnet->hosts->map(fn (IpHost $host): array => $this->serializeHost($host))->all(),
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
