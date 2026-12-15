<?php

namespace Database\Seeders;

use App\Models\PermissionTemplate;
use App\Models\User;
use App\Support\PermissionRegistry;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(PermissionTemplateSeeder::class);

        $standardTemplate = PermissionTemplate::query()->where('slug', 'noc-standar')->first();

        User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator NOC',
                'email' => 'admin@noc.com',
                'email_verified_at' => now(),
                'password' => 'admin123',
                'role' => User::ROLE_ADMIN,
                'permission_template_id' => null,
                'permissions' => null,
                'access_scopes' => null,
                'allowed_ips' => null,
                'is_active' => true,
                'expires_at' => null,
                'must_change_password' => false,
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'noc'],
            [
                'name' => 'Operator NOC',
                'email' => 'noc@noc.com',
                'email_verified_at' => now(),
                'password' => 'noc123',
                'role' => User::ROLE_USER,
                'permission_template_id' => $standardTemplate?->id,
                'permissions' => PermissionRegistry::defaultNocPermissions(),
                'access_scopes' => null,
                'allowed_ips' => null,
                'is_active' => true,
                'expires_at' => null,
                'must_change_password' => false,
            ]
        );

        $this->call(TopologySeeder::class);
    }
}
