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

    public function test_noc_custom_permissions_are_enforced(): void
    {
        $readonlyNoc = User::factory()->noc([])->create();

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

        $this->actingAs($readonlyNoc)->get('/')->assertOk();
        $this->actingAs($readonlyNoc)->getJson('/api/ipam/state')->assertOk();

        $this->actingAs($readonlyNoc)->postJson('/api/subnets', [
            'vlan' => 'VLAN 200',
            'cidr' => '10.20.0.0/24',
            'category' => 'Management',
            'node' => 'Core',
        ])->assertForbidden();

        $this->actingAs($readonlyNoc)->postJson("/api/subnets/{$subnet->id}/hosts", [
            'ip' => '10.10.2.2',
            'device' => 'Switch',
            'status' => 'Active',
        ])->assertForbidden();

        $this->actingAs($readonlyNoc)
            ->patchJson("/api/hosts/{$host->id}/cycle-status")
            ->assertForbidden();

        $this->actingAs($readonlyNoc)
            ->postJson('/api/ipam/reset-default')
            ->assertForbidden();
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
