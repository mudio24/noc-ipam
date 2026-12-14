<?php

namespace Tests\Feature;

use App\Models\IpHost;
use App\Models\Subnet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->noc()->inactive()->create([
            'username' => 'noc_off',
            'password' => 'secret123',
        ]);

        $response = $this->post(route('login.submit'), [
            'login' => 'noc_off',
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_noc_user_cannot_access_user_management_endpoints(): void
    {
        $noc = User::factory()->noc()->create();

        $this->actingAs($noc)
            ->getJson('/api/users')
            ->assertForbidden();

        $this->actingAs($noc)
            ->postJson('/api/users', [
                'name' => 'Test',
                'username' => 'tester',
                'email' => 'tester@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => 'user',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_crud_users_and_custom_permissions(): void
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
            'permissions' => ['manage_hosts', 'use_calculator'],
        ]);

        $createResponse->assertCreated();
        $createdId = $createResponse->json('user.id');

        $this->assertDatabaseHas('users', [
            'id' => $createdId,
            'username' => 'noc_budi',
            'role' => 'user',
            'is_active' => 1,
        ]);

        $createdUser = User::findOrFail($createdId);
        $this->assertSame(['manage_hosts', 'use_calculator'], $createdUser->permissions);

        $this->actingAs($admin)->putJson("/api/users/{$createdId}", [
            'name' => 'Budi NOC Senior',
            'username' => 'noc_budi',
            'email' => 'budi@noc-ipam.local',
            'role' => 'user',
            'is_active' => false,
            'permissions' => ['manage_subnets', 'manage_hosts'],
        ])->assertOk();

        $createdUser->refresh();
        $this->assertSame('Budi NOC Senior', $createdUser->name);
        $this->assertFalse($createdUser->is_active);
        $this->assertSame(['manage_subnets', 'manage_hosts'], $createdUser->permissions);

        $this->actingAs($admin)->deleteJson("/api/users/{$createdId}")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $createdId]);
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

    public function test_user_can_update_own_password(): void
    {
        $noc = User::factory()->noc()->create([
            'password' => 'oldpass123',
        ]);

        $this->actingAs($noc)->putJson('/api/profile/password', [
            'current_password' => 'oldpass123',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertOk();

        $this->post(route('logout'));

        $this->post(route('login.submit'), [
            'login' => $noc->username,
            'password' => 'newpass123',
        ])->assertRedirect(route('dashboard'));
    }
}
