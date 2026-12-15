<?php

namespace App\Support;

class PermissionRegistry
{
    /**
     * Structured granular permission catalog grouped by module.
     *
     * @return list<array<string, mixed>>
     */
    public static function groups(): array
    {
        return [
            [
                'key' => 'subnets',
                'label' => 'Subnet & VLAN',
                'description' => 'Kontrol akses terhadap segmen subnet dan VLAN distribusi',
                'permissions' => [
                    ['key' => 'subnets.view', 'label' => 'Lihat daftar Subnet & VLAN', 'short' => 'Lihat Subnet'],
                    ['key' => 'subnets.create', 'label' => 'Tambah Subnet / VLAN baru', 'short' => 'Tambah Subnet'],
                    ['key' => 'subnets.update', 'label' => 'Edit data Subnet / VLAN', 'short' => 'Edit Subnet'],
                    ['key' => 'subnets.delete', 'label' => 'Hapus Subnet / VLAN', 'short' => 'Hapus Subnet'],
                ],
            ],
            [
                'key' => 'hosts',
                'label' => 'Alokasi IP Host',
                'description' => 'Kontrol akses pada entri IP perangkat di dalam subnet',
                'permissions' => [
                    ['key' => 'hosts.view', 'label' => 'Lihat daftar IP Host di drawer', 'short' => 'Lihat Host'],
                    ['key' => 'hosts.create', 'label' => 'Tambah entri IP Host baru', 'short' => 'Tambah Host'],
                    ['key' => 'hosts.update', 'label' => 'Edit informasi IP Host', 'short' => 'Edit Host'],
                    ['key' => 'hosts.delete', 'label' => 'Hapus entri IP Host', 'short' => 'Hapus Host'],
                    ['key' => 'hosts.cycle_status', 'label' => 'Rotasi cepat status (Active/Reserved/Free)', 'short' => 'Ubah Status IP'],
                ],
            ],
            [
                'key' => 'tools',
                'label' => 'Calculator & Data',
                'description' => 'Akses tool subnetting, ekspor laporan, impor JSON, dan reset topologi',
                'permissions' => [
                    ['key' => 'calculator.use', 'label' => 'Gunakan Subnet Calculator & VLSM Splitter', 'short' => 'Calculator'],
                    ['key' => 'data.export', 'label' => 'Export Backup JSON & Laporan CSV', 'short' => 'Export Data'],
                    ['key' => 'data.import', 'label' => 'Import Backup JSON (Timpa Topologi)', 'short' => 'Import JSON'],
                    ['key' => 'data.reset_default', 'label' => 'Reset Data ke Topologi Awal ISP', 'short' => 'Reset Default'],
                    ['key' => 'logs.view', 'label' => 'Lihat Halaman Log Aktivitas & Audit Trail', 'short' => 'Log Aktivitas'],
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function allKeys(): array
    {
        $keys = [];
        foreach (self::groups() as $group) {
            foreach ($group['permissions'] as $perm) {
                $keys[] = $perm['key'];
            }
        }

        return $keys;
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        $map = [];
        foreach (self::groups() as $group) {
            foreach ($group['permissions'] as $perm) {
                $map[$perm['key']] = $perm['label'];
            }
        }

        return $map;
    }

    /**
     * @return array<string, string>
     */
    public static function shortLabels(): array
    {
        $map = [];
        foreach (self::groups() as $group) {
            foreach ($group['permissions'] as $perm) {
                $map[$perm['key']] = $perm['short'];
            }
        }

        return $map;
    }

    /**
     * @return list<string>
     */
    public static function defaultNocPermissions(): array
    {
        return [
            'subnets.view',
            'subnets.create',
            'subnets.update',
            'hosts.view',
            'hosts.create',
            'hosts.update',
            'hosts.cycle_status',
            'calculator.use',
            'data.export',
        ];
    }

    /**
     * Expand legacy coarse permission keys into granular keys while keeping valid granular keys.
     *
     * @param  array<int, string>  $permissions
     * @return list<string>
     */
    public static function normalize(array $permissions): array
    {
        $legacyMap = [
            'manage_subnets' => ['subnets.view', 'subnets.create', 'subnets.update', 'subnets.delete'],
            'manage_hosts' => ['hosts.view', 'hosts.create', 'hosts.update', 'hosts.delete', 'hosts.cycle_status'],
            'use_calculator' => ['calculator.use'],
            'import_export' => ['data.export', 'data.import'],
            'reset_default' => ['data.reset_default'],
        ];

        $valid = array_flip(self::allKeys());
        $resolved = [];

        foreach ($permissions as $key) {
            if (isset($legacyMap[$key])) {
                foreach ($legacyMap[$key] as $expanded) {
                    $resolved[$expanded] = true;
                }
            } elseif (isset($valid[$key])) {
                $resolved[$key] = true;
            }
        }

        return array_keys($resolved);
    }

    /**
     * Default system credential templates seeded into `permission_templates`.
     *
     * @return list<array<string, mixed>>
     */
    public static function defaultTemplates(): array
    {
        return [
            [
                'name' => 'NOC Standar',
                'slug' => 'noc-standar',
                'description' => 'Kelola subnet & host sehari-hari, calculator, dan export data tanpa hapus subnet/reset.',
                'permissions' => self::defaultNocPermissions(),
                'access_scopes' => null,
                'is_system' => true,
            ],
            [
                'name' => 'NOC L1 Shift',
                'slug' => 'noc-l1-shift',
                'description' => 'Monitoring subnet, tambah/edit/rotasi status IP host, dan Subnet Calculator.',
                'permissions' => [
                    'subnets.view',
                    'hosts.view',
                    'hosts.create',
                    'hosts.update',
                    'hosts.cycle_status',
                    'calculator.use',
                ],
                'access_scopes' => null,
                'is_system' => true,
            ],
            [
                'name' => 'Engineer IPAM Penuh',
                'slug' => 'engineer-ipam-penuh',
                'description' => 'Akses penuh seluruh operasi IPAM, import/export, dan reset topologi (tanpa Kelola User).',
                'permissions' => self::allKeys(),
                'access_scopes' => null,
                'is_system' => true,
            ],
            [
                'name' => 'Auditor Read-Only',
                'slug' => 'auditor-read-only',
                'description' => 'Hanya melihat inventaris IPAM, menggunakan Subnet Calculator, export laporan, dan melihat log aktivitas.',
                'permissions' => [
                    'subnets.view',
                    'hosts.view',
                    'calculator.use',
                    'data.export',
                    'logs.view',
                ],
                'access_scopes' => null,
                'is_system' => true,
            ],
        ];
    }
}
