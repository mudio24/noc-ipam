<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_and_ipam_actions_are_recorded_in_activity_logs(): void
    {
        $admin = User::factory()->admin()->create([
            'username' => 'admin_audit',
            'password' => 'secret123',
        ]);

        // Failed login
        $this->post(route('login.submit'), [
            'login' => 'admin_audit',
            'password' => 'wrongpass',
        ])->assertSessionHasErrors('login');

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'auth',
            'action' => 'login_failed',
            'severity' => 'warning',
        ]);

        // Successful login
        $this->post(route('login.submit'), [
            'login' => 'admin_audit',
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'module' => 'auth',
            'action' => 'login',
            'severity' => 'success',
        ]);

        // Subnet create & update
        $subRes = $this->actingAs($admin)->postJson('/api/subnets', [
            'vlan' => 'VLAN 220',
            'cidr' => '172.20.20.0/30',
            'category' => 'PTP Transport',
            'node' => 'POP Audit',
            'description' => 'Audit test',
        ])->assertCreated();

        $subnetId = $subRes->json('subnet.id');

        $this->actingAs($admin)->putJson("/api/subnets/{$subnetId}", [
            'vlan' => 'VLAN 220',
            'cidr' => '172.20.20.0/29',
            'category' => 'PTP Transport',
            'node' => 'POP Audit',
            'description' => 'Updated prefix',
        ])->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'subnet',
            'action' => 'created',
            'subject_id' => $subnetId,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'subnet',
            'action' => 'updated',
            'subject_id' => $subnetId,
        ]);
    }

    public function test_activity_log_permissions_filters_export_and_purge(): void
    {
        $admin = User::factory()->admin()->create();
        $nocWithLogs = User::factory()->noc(['subnets.view', 'logs.view'])->create();
        $nocWithoutLogs = User::factory()->noc(['subnets.view'])->create();

        ActivityLog::create([
            'user_id' => $admin->id,
            'actor_name' => $admin->name,
            'actor_username' => $admin->username,
            'actor_role' => 'admin',
            'module' => 'subnet',
            'action' => 'created',
            'severity' => 'success',
            'subject_label' => 'VLAN 99',
            'description' => 'Tambah VLAN 99',
            'created_at' => now()->subDays(45),
        ]);

        ActivityLog::create([
            'user_id' => $admin->id,
            'actor_name' => $admin->name,
            'actor_username' => $admin->username,
            'actor_role' => 'admin',
            'module' => 'auth',
            'action' => 'login_failed',
            'severity' => 'warning',
            'subject_label' => 'unknown',
            'description' => 'Login gagal',
            'created_at' => now(),
        ]);

        // NOC without logs.view is forbidden
        $this->actingAs($nocWithoutLogs)->getJson('/api/activity-logs')->assertForbidden();
        $this->actingAs($nocWithoutLogs)->get('/api/activity-logs/export-csv')->assertForbidden();

        // NOC with logs.view can read & export, but cannot purge
        $res = $this->actingAs($nocWithLogs)
            ->getJson('/api/activity-logs?module=auth&severity=warning')
            ->assertOk();

        $this->assertCount(1, $res->json('logs'));
        $this->assertSame('login_failed', $res->json('logs.0.action'));

        $this->actingAs($nocWithLogs)
            ->get('/api/activity-logs/export-csv')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($nocWithLogs)
            ->deleteJson('/api/activity-logs/purge', ['days' => 30])
            ->assertForbidden();

        // Admin can purge logs older than 30 days (removes the 45-day-old entry, keeps today + adds purge audit log)
        $this->actingAs($admin)
            ->deleteJson('/api/activity-logs/purge', ['days' => 30])
            ->assertOk()
            ->assertJsonPath('deleted_count', 1);

        $this->assertDatabaseMissing('activity_logs', ['subject_label' => 'VLAN 99']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'logs_purged']);
    }
}
