<?php

namespace Database\Seeders;

use App\Models\Subnet;
use App\Support\InitialTopologyData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TopologySeeder extends Seeder
{
    public function run(): void
    {
        if (Subnet::query()->exists()) {
            return;
        }

        self::seedFresh();
    }

    public static function seedFresh(?int $userId = null): void
    {
        DB::transaction(function () use ($userId): void {
            Subnet::query()->delete();

            foreach (InitialTopologyData::subnets() as $index => $item) {
                $subnet = Subnet::create([
                    'vlan' => $item['vlan'],
                    'cidr' => $item['cidr'],
                    'category' => $item['category'],
                    'node' => $item['node'],
                    'description' => $item['description'],
                    'sort_order' => $index + 1,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);

                foreach ($item['hosts'] as $host) {
                    $subnet->hosts()->create([
                        'ip' => $host['ip'],
                        'device' => $host['device'],
                        'iface' => $host['iface'] ?? null,
                        'status' => $host['status'] ?? 'Active',
                        'note' => $host['note'] ?? null,
                        'created_by' => $userId,
                        'updated_by' => $userId,
                    ]);
                }
            }
        });
    }
}
