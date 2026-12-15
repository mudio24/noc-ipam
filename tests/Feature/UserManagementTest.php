<?php

namespace Tests\Feature;

use App\Models\PermissionTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_username_or_email(): void
    {
        $noc = User::factory()->noc()->create([
            'username' => 'noc_shift1',
            'email' => 'noc1@noc-ipam.local',
            'password' => 'secret123',
        ]);

        $this->post(route('login.submit'), [
            'login' => 'noc_shift1',
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($noc);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.submit'), [
            'login' => 'noc1@noc-ipam.local',
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($noc);
    }

    public function test_inactive_or_expired_user_cannot_login(): void
    {
        User::factory()->noc()->inactive()->create([
            'username' => 'noc_off',
            'password' => 'secret123',
        ]);

        User::factory()->noc()->expired()->create([
            'username' => 'noc_exp',
            'password' => 'secret123',
        ]);

        $this->post(route('login.submit'), [
            'login' => 'noc_off',
            'password' => 'secret123',
        ])->assertSessionHasErrors('login');

        $this->post(route('login.submit'), [
            'login' => 'noc_exp',
            'password' => 'secret123',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_ip_whitelist_is_enforced_on_login(): void
    {
        $noc = User::factory()->noc()->create([
            'username' => 'noc_iplock',
            'password' => 'secret123',
            'allowed_ips' => ['192.168.22.0/24'],
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.99.99.5'])
            ->post(route('login.submit'), [
                'login' => 'noc_iplock',
                'password' => 'secret123',
            ])
            ->assertSessionHasErrors('login');

        $this->assertGuest();

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.22.45'])
            ->post(route('login.submit'), [
                'login' => 'noc_iplock',
                'password' => 'secret123',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($noc);
    }

    public function test_must_change_password_blocks_api_until_changed(): void
    {
        $noc = User::factory()->noc()->create([
            'password' => 'oldpass123',
            'must_change_password' => true,
        ]);

        $this->actingAs($noc)
            ->getJson('/api/ipam/state')
            ->assertForbidden()
            ->assertJsonPath('must_change_password', true);

        $this->actingAs($noc)
            ->putJson('/api/profile/password', [
                'current_password' => 'oldpass123',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertOk()
            ->assertJsonPath('must_change_password', false);

        $noc->refresh();
        $this->assertFalse($noc->must_change_password);

        $this->actingAs($noc)
            ->getJson('/api/ipam/state')
            ->assertOk();
    }

    public function test_noc_user_cannot_access_user_or_template_management_endpoints(): void
    {
        $noc = User::factory()->noc()->create();

        $this->actingAs($noc)->getJson('/api/users')->assertForbidden();
        $this->actingAs($noc)->getJson('/api/permission-templates')->assertForbidden();
        $this->actingAs($noc)->postJson('/api/users', [
            'name' => 'Test',
            'username' => 'tester',
            'email' => 'tester@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'user',
        ])->assertForbidden();
    }

    public function test_admin_can_crud_users_with_granular_permissions_scopes_and_security(): void
    {
        $admin = User::factory()->admin()->create();

        $createResponse = $this->actingAs($admin)->postJson('/api/users', [
            'name' => 'Budi NOC',
            'username' => 'noc_budi',
            'email' => 'budi@noc-ipam.local',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
            'is_active' => true,
            'must_change_password' => true,
            'expires_at' => now()->addDays(7)->toDateTimeString(),
            'allowed_ips' => ['192.168.22.0/24', '127.0.0.1'],
            'permissions' => ['subnets.view', 'hosts.view', 'hosts.cycle_status', 'calculator.use'],
            'access_scopes' => [
                'categories' => ['PPPoE'],
                'nodes' => ['POP Caswan'],
                'subnet_ids' => [],
            ],
        ]);

        $createResponse->assertCreated();
        $createdId = $createResponse->json('user.id');

        $createdUser = User::findOrFail($createdId);
        $this->assertSame(['subnets.view', 'hosts.view', 'hosts.cycle_status', 'calculator.use'], $createdUser->permissions);
        $this->assertSame(['192.168.22.0/24', '127.0.0.1'], $createdUser->allowed_ips);
        $this->assertTrue($createdUser->must_change_password);
        $this->assertTrue($createdUser->hasRestrictedScope());

        // Seed a fake session row and test Force Logout
        DB::table('sessions')->insert([
            'id' => 'test-session-1',
            'user_id' => $createdId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'a:0:{}',
            'last_activity' => time(),
        ]);

        $this->actingAs($admin)
            ->postJson("/api/users/{$createdId}/revoke-sessions")
            ->assertOk()
            ->assertJsonPath('active_sessions_count', 0);

        $this->assertDatabaseMissing('sessions', ['id' => 'test-session-1']);

        $this->actingAs($admin)->deleteJson("/api/users/{$createdId}")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $createdId]);
    }

    public function test_admin_can_crud_permission_templates_and_system_templates_are_protected(): void
    {
        $admin = User::factory()->admin()->create();

        $systemTpl = PermissionTemplate::create([
            'name' => 'NOC Standar',
            'slug' => 'noc-standar',
            'permissions' => ['subnets.view', 'hosts.view'],
            'is_system' => true,
        ]);

        $this->actingAs($admin)
            ->deleteJson("/api/permission-templates/{$systemTpl->id}")
            ->assertStatus(422);

        $createRes = $this->actingAs($admin)->postJson('/api/permission-templates', [
            'name' => 'Teknisi POP Caswan',
            'description' => 'Hanya kelola host di POP Caswan',
            'permissions' => ['subnets.view', 'hosts.view', 'hosts.create', 'hosts.cycle_status'],
            'access_scopes' => [
                'categories' => [],
                'nodes' => ['POP Caswan'],
                'subnet_ids' => [],
            ],
        ]);

        $createRes->assertCreated();
        $tplId = $createRes->json('template.id');

        $this->actingAs($admin)->putJson("/api/permission-templates/{$tplId}", [
            'name' => 'Teknisi POP Caswan v2',
            'description' => 'Updated',
            'permissions' => ['subnets.view', 'hosts.view'],
            'access_scopes' => null,
        ])->assertOk()->assertJsonPath('template.name', 'Teknisi POP Caswan v2');

        $this->actingAs($admin)->deleteJson("/api/permission-templates/{$tplId}")->assertOk();
        $this->assertDatabaseMissing('permission_templates', ['id' => $tplId]);
    }

    public function test_admin_cannot_delete_or_demote_self(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->putJson("/api/users/{$admin->id}", [
            'name' => $admin->name,
            'username' => $admin->username,
            'email' => $admin->email,
            'role' => 'user',
            'is_active' => true,
        ])->assertStatus(422);

        $this->actingAs($admin)->deleteJson("/api/users/{$admin->id}")
            ->assertStatus(422);
    }
}
