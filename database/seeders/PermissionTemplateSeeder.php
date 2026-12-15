<?php

namespace Database\Seeders;

use App\Models\PermissionTemplate;
use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;

class PermissionTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionRegistry::defaultTemplates() as $template) {
            PermissionTemplate::query()->updateOrCreate(
                ['slug' => $template['slug']],
                [
                    'name' => $template['name'],
                    'description' => $template['description'],
                    'permissions' => $template['permissions'],
                    'access_scopes' => $template['access_scopes'],
                    'is_system' => $template['is_system'],
                ]
            );
        }
    }
}
