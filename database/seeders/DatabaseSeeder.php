<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator NOC',
                'email' => 'admin@noc-ipam.local',
                'email_verified_at' => now(),
                'password' => 'admin123',
                'role' => User::ROLE_ADMIN,
                'permissions' => null,
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'noc'],
            [
                'name' => 'Operator NOC',
                'email' => 'noc@noc-ipam.local',
                'email_verified_at' => now(),
                'password' => 'noc123',
                'role' => User::ROLE_USER,
                'permissions' => User::DEFAULT_NOC_PERMISSIONS,
                'is_active' => true,
            ]
        );

        $this->call(TopologySeeder::class);
    }
}
