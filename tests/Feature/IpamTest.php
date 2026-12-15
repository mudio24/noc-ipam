<?php

namespace Tests\Feature;

use App\Models\IpHost;
use App\Models\Subnet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IpamTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_subnet_and_hosts(): void
    {
        $admin = User::factory()->admin()->create();

        $subnetRes = $this->actingAs($admin)->postJson('/api/subnets', [
            'vlan' => 'VLAN 115',
            'cidr' => '172.24.26.0/30',
            'category' => 'PTP Transport',
            'node' => 'POP Timur',
            'description' => 'PTP Link baru',
        ]);

        $subnetRes->assertCreated();
        $subnetId = $subnetRes->json('subnet.id');

        $hostRes = $this->actingAs($admin)->postJson("/api/subnets/{$subnetId}/hosts", [
            'ip' => '172.24.26.1',
            'device' => 'RO CORE',
            'iface' => 'vlan115',
            'status' => 'Active',
            'note' => 'Gateway',
        ]);

        $hostRes->assertCreated();
        $hostId = $hostRes->json('host.id');

        $this->actingAs($admin)
            ->patchJson("/api/hosts/{$hostId}/cycle-status")
            ->assertOk()
            ->assertJsonPath('host.status', 'Reserved');

        $this->actingAs($admin)
            ->putJson("/api/hosts/{$hostId}", [
                'ip' => '172.24.26.1',
                'device' => 'RO CORE 2',
                'iface' => 'vlan115',
                'status' => 'Free',
                'note' => 'Updated',
            ])
            ->assertOk()
            ->assertJsonPath('host.device', 'RO CORE 2');

        $this->actingAs($admin)->deleteJson("/api/hosts/{$hostId}")->assertOk();
        $this->assertDatabaseMissing('ip_hosts', ['id' => $hostId]);

        $this->actingAs($admin)->deleteJson("/api/subnets/{$subnetId}")->assertOk();
        $this->assertDatabaseMissing('subnets', ['id' => $subnetId]);
    }

    public function test_noc_granular_permissions_are_enforced_per_action(): void
    {
        $shiftNoc = User::factory()->noc([
            'subnets.view',
            'hosts.view',
            'hosts.cycle_status',
        ])->create();

        $subnet = Subnet::create([
            'vlan' => 'VLAN 99',
            'cidr' => '10.10.2.0/24',
            'category' => 'Management',
            'node' => 'Core',
        ]);

        $host = $subnet->hosts()->create([
            'ip' => '10.10.2.1',
            'device' => 'Router',
            'status' => 'Active',
        ]);

        // Allowed: view & cycle status
        $this->actingAs($shiftNoc)->getJson('/api/ipam/state')->assertOk();
        $this->actingAs($shiftNoc)
            ->patchJson("/api/hosts/{$host->id}/cycle-status")
            ->assertOk()
            ->assertJsonPath('host.status', 'Reserved');

        // Forbidden: create/delete subnet, create/delete host, reset
        $this->actingAs($shiftNoc)->postJson('/api/subnets', [
            'vlan' => 'VLAN 200',
            'cidr' => '10.20.0.0/24',
            'category' => 'Management',
            'node' => 'Core',
        ])->assertForbidden();

        $this->actingAs($shiftNoc)->deleteJson("/api/subnets/{$subnet->id}")->assertForbidden();

        $this->actingAs($shiftNoc)->postJson("/api/subnets/{$subnet->id}/hosts", [
            'ip' => '10.10.2.2',
            'device' => 'Switch',
            'status' => 'Active',
        ])->assertForbidden();

        $this->actingAs($shiftNoc)->deleteJson("/api/hosts/{$host->id}")->assertForbidden();
        $this->actingAs($shiftNoc)->postJson('/api/ipam/reset-default')->assertForbidden();
    }

    public function test_noc_access_scopes_filter_and_protect_subnets(): void
    {
        $caswanSubnet = Subnet::create([
            'vlan' => 'VLAN 114',
            'cidr' => '172.24.25.0/30',
            'category' => 'PTP Transport',
            'node' => 'POP Caswan',
        ]);
        $caswanHost = $caswanSubnet->hosts()->create([
            'ip' => '172.24.25.2',
            'device' => 'POP Caswan',
            'status' => 'Active',
        ]);

        $coreSubnet = Subnet::create([
            'vlan' => 'VLAN 99',
            'cidr' => '10.10.2.0/24',
            'category' => 'Management',
            'node' => 'Core & Distribusi',
        ]);
        $coreHost = $coreSubnet->hosts()->create([
            'ip' => '10.10.2.1',
            'device' => 'RO DIST',
            'status' => 'Active',
        ]);

        $scopedNoc = User::factory()->noc([
            'subnets.view',
            'subnets.create',
            'subnets.update',
            'hosts.view',
            'hosts.cycle_status',
            'data.reset_default',
        ])->create([
            'access_scopes' => [
                'categories' => [],
                'nodes' => ['POP Caswan'],
                'subnet_ids' => [],
            ],
        ]);

        // Only sees POP Caswan subnet
        $stateRes = $this->actingAs($scopedNoc)->getJson('/api/ipam/state')->assertOk();
        $this->assertCount(1, $stateRes->json('subnets'));
        $this->assertSame('VLAN 114', $stateRes->json('subnets.0.vlan'));

        // Can cycle host inside scope
        $this->actingAs($scopedNoc)->patchJson("/api/hosts/{$caswanHost->id}/cycle-status")->assertOk();

        // Cannot touch host or subnet outside scope
        $this->actingAs($scopedNoc)->patchJson("/api/hosts/{$coreHost->id}/cycle-status")->assertForbidden();
        $this->actingAs($scopedNoc)->putJson("/api/subnets/{$coreSubnet->id}", [
            'vlan' => 'VLAN 99',
            'cidr' => '10.10.2.0/24',
            'category' => 'Management',
            'node' => 'Core & Distribusi',
        ])->assertForbidden();

        // Cannot create subnet outside scope
        $this->actingAs($scopedNoc)->postJson('/api/subnets', [
            'vlan' => 'VLAN 888',
            'cidr' => '10.88.0.0/24',
            'category' => 'Management',
            'node' => 'Core & Distribusi',
        ])->assertForbidden();

        // Restricted scope cannot reset whole topology
        $this->actingAs($scopedNoc)->postJson('/api/ipam/reset-default')->assertForbidden();
    }

    public function test_admin_can_reset_default_and_import_json(): void
    {
        $admin = User::factory()->admin()->create();

        $resetRes = $this->actingAs($admin)->postJson('/api/ipam/reset-default');
        $resetRes->assertOk();
        $this->assertCount(8, $resetRes->json('subnets'));
        $this->assertSame(8, Subnet::count());
        $this->assertGreaterThan(15, IpHost::count());

        $importRes = $this->actingAs($admin)->postJson('/api/ipam/import', [
            'subnets' => [
                [
                    'vlan' => 'VLAN 500',
                    'cidr' => '10.50.0.0/24',
                    'category' => 'Management',
                    'node' => 'Lab POP',
                    'description' => 'Imported segment',
                    'hosts' => [
                        [
                            'ip' => '10.50.0.1',
                            'device' => 'Lab Router',
                            'iface' => 'eth1',
                            'status' => 'Active',
                            'note' => 'Imported host',
                        ],
                    ],
                ],
            ],
        ]);

        $importRes->assertOk();
        $this->assertSame(1, Subnet::count());
        $this->assertDatabaseHas('subnets', ['vlan' => 'VLAN 500']);
        $this->assertDatabaseHas('ip_hosts', ['ip' => '10.50.0.1']);
    }
}
