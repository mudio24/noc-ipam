<?php

namespace App\Support;

class InitialTopologyData
{
    /**
     * Baseline ISP topology data migrated from the standalone HTML IPAM prototype.
     *
     * @return list<array<string, mixed>>
     */
    public static function subnets(): array
    {
        return [
            [
                'vlan' => 'VLAN 99',
                'cidr' => '10.10.2.0/24',
                'category' => 'Management',
                'node' => 'Core & Distribusi',
                'description' => 'Network Management Out-of-Band / In-Band seluruh Router & Switch CRS',
                'hosts' => [
                    ['ip' => '10.10.2.1', 'device' => 'RO ROUTING DIST BISNIS', 'iface' => 'vlan99 (eth1)', 'status' => 'Active', 'note' => 'Gateway & L3 Distribution Bisnis'],
                    ['ip' => '10.10.2.2', 'device' => 'SW DIST CRS 326', 'iface' => 'vlan99 (bridge1)', 'status' => 'Active', 'note' => 'Switch Distribusi CRS326'],
                    ['ip' => '10.10.2.3', 'device' => 'RO DIST PPPOE', 'iface' => 'vlan99 (eth1)', 'status' => 'Active', 'note' => 'Router Distribusi PPPoE'],
                    ['ip' => '10.10.2.4', 'device' => 'SW DIST CRS 354', 'iface' => 'vlan99 (bridge1)', 'status' => 'Active', 'note' => 'Switch Distribusi CRS354'],
                    ['ip' => '10.10.2.5', 'device' => 'RO DIST WANTO', 'iface' => 'vlan99 (eth1)', 'status' => 'Active', 'note' => 'Router Distribusi Wanto'],
                    ['ip' => '10.10.2.6', 'device' => 'RO DIST AWIK', 'iface' => 'vlan99 (eth1)', 'status' => 'Active', 'note' => 'Router Distribusi Awik'],
                    ['ip' => '10.10.2.7', 'device' => 'POP Caswan', 'iface' => 'vlan99 (eth1)', 'status' => 'Active', 'note' => 'Router POP Caswan'],
                    ['ip' => '10.10.2.10', 'device' => 'phpIPAM / Monitoring LXC', 'iface' => 'vmbr0.99', 'status' => 'Reserved', 'note' => 'Alokasi cadangan server IPAM / Monitoring Proxmox'],
                ],
            ],
            [
                'vlan' => 'VLAN 1926',
                'cidr' => '172.30.31.0/29',
                'category' => 'PTP Transport',
                'node' => 'Gateway INEOS - Distribusi',
                'description' => 'Uplink / Internet Transport INEOS menuju Distribusi Bisnis & PPPoE',
                'hosts' => [
                    ['ip' => '172.30.31.1', 'device' => 'RO GATEWAY INEOS / METRO INEOS', 'iface' => 'vlan1926 (eth2)', 'status' => 'Active', 'note' => 'Gateway Uplink INEOS'],
                    ['ip' => '172.30.31.2', 'device' => 'RO DIST PPPOE', 'iface' => 'vlan1926 (eth1)', 'status' => 'Active', 'note' => 'Peer PPPoE Uplink'],
                    ['ip' => '172.30.31.3', 'device' => 'RO ROUTING DIST BISNIS', 'iface' => 'vlan1926 (eth1)', 'status' => 'Active', 'note' => 'Peer Distribusi Bisnis'],
                    ['ip' => '172.30.31.4', 'device' => 'Spare Uplink / Failover', 'iface' => 'vlan1926', 'status' => 'Free', 'note' => 'Slot tersedia di blok /29 (.4 - .6)'],
                ],
            ],
            [
                'vlan' => 'VLAN 112',
                'cidr' => '172.27.29.0/30',
                'category' => 'PTP Transport',
                'node' => 'RO DIST AWIK',
                'description' => 'PTP Link RO ROUTING DIST BISNIS <-> RO DIST AWIK',
                'hosts' => [
                    ['ip' => '172.27.29.1', 'device' => 'RO ROUTING DIST BISNIS', 'iface' => 'vlan112 (eth1)', 'status' => 'Active', 'note' => 'Gateway PTP ke Awik'],
                    ['ip' => '172.27.29.2', 'device' => 'RO DIST AWIK', 'iface' => 'vlan112 (eth1)', 'status' => 'Active', 'note' => 'Peer PTP Awik'],
                ],
            ],
            [
                'vlan' => 'VLAN 113',
                'cidr' => '172.23.24.0/30',
                'category' => 'PTP Transport',
                'node' => 'RO DIST WANTO',
                'description' => 'PTP Link RO ROUTING DIST BISNIS <-> RO DIST WANTO',
                'hosts' => [
                    ['ip' => '172.23.24.1', 'device' => 'RO ROUTING DIST BISNIS', 'iface' => 'vlan113 (eth1)', 'status' => 'Active', 'note' => 'Gateway PTP ke Wanto'],
                    ['ip' => '172.23.24.2', 'device' => 'RO DIST WANTO', 'iface' => 'vlan113 (eth1)', 'status' => 'Active', 'note' => 'Peer PTP Wanto'],
                ],
            ],
            [
                'vlan' => 'VLAN 114',
                'cidr' => '172.24.25.0/30',
                'category' => 'PTP Transport',
                'node' => 'POP Caswan',
                'description' => 'PTP Link RO ROUTING DIST BISNIS <-> POP Caswan (samakan prefix /30 di sisi Dist Bisnis)',
                'hosts' => [
                    ['ip' => '172.24.25.1', 'device' => 'RO ROUTING DIST BISNIS', 'iface' => 'vlan114 (eth1)', 'status' => 'Active', 'note' => 'Gateway PTP ke POP Caswan (perlu disesuaikan dari /24 ke /30)'],
                    ['ip' => '172.24.25.2', 'device' => 'POP Caswan', 'iface' => 'vlan114 (eth1)', 'status' => 'Active', 'note' => 'Peer PTP POP Caswan'],
                ],
            ],
            [
                'vlan' => 'VLAN 400',
                'cidr' => 'PPPoE Pool / Service',
                'category' => 'PPPoE',
                'node' => 'RO DIST PPPOE',
                'description' => 'Trunk VLAN 400 PPPoE Service melintasi SW DIST CRS 326 & CRS 354',
                'hosts' => [
                    ['ip' => 'PPPoE-Server-400', 'device' => 'RO DIST PPPOE', 'iface' => 'vlan400 (eth1)', 'status' => 'Active', 'note' => 'Concentrator PPPoE pelanggan segmen VLAN 400'],
                ],
            ],
            [
                'vlan' => 'VLAN 440',
                'cidr' => 'PPPoE Pool / Service',
                'category' => 'PPPoE',
                'node' => 'RO DIST PPPOE',
                'description' => 'Trunk VLAN 440 PPPoE Service melintasi SW DIST CRS 326 & CRS 354',
                'hosts' => [
                    ['ip' => 'PPPoE-Server-440', 'device' => 'RO DIST PPPOE', 'iface' => 'vlan440 (eth1)', 'status' => 'Active', 'note' => 'Concentrator PPPoE pelanggan segmen VLAN 440'],
                ],
            ],
            [
                'vlan' => 'Local Admin',
                'cidr' => '192.168.22.0/24',
                'category' => 'Local/Lab',
                'node' => 'RO ROUTING DIST BISNIS (eth2)',
                'description' => 'Akses Workstation Admin / NOC langsung ke Router Distribusi Bisnis',
                'hosts' => [
                    ['ip' => '192.168.22.1', 'device' => 'RO ROUTING DIST BISNIS', 'iface' => 'eth2', 'status' => 'Active', 'note' => 'DHCP Server / Gateway NOC'],
                    ['ip' => '192.168.22.254', 'device' => 'Win (PC Admin NOC)', 'iface' => 'e0', 'status' => 'Active', 'note' => 'Workstation NOC DHCP Client'],
                ],
            ],
        ];
    }
}
