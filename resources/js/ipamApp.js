export default function ipamApp(initialData) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    async function apiRequest(url, method = 'GET', body = null) {
        const options = {
            method,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        };

        if (body !== null) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        const response = await fetch(url, options);
        let data = {};
        try {
            data = await response.json();
        } catch (_) {
            data = {};
        }

        if (!response.ok) {
            if (response.status === 401) {
                window.location.href = '/login';
            }
            const firstFieldError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            const err = new Error(firstFieldError || data.message || 'Terjadi kesalahan pada server.');
            err.status = response.status;
            err.errors = data.errors || {};
            throw err;
        }

        return data;
    }

    function emptyScope() {
        return { categories: [], nodes: [], subnet_ids: [] };
    }

    function normalizeScopeForForm(scopes) {
        if (!scopes || typeof scopes !== 'object') {
            return { mode: 'all', scopes: emptyScope() };
        }
        const categories = Array.isArray(scopes.categories) ? [...scopes.categories] : [];
        const nodes = Array.isArray(scopes.nodes) ? [...scopes.nodes] : [];
        const subnetIds = Array.isArray(scopes.subnet_ids) ? scopes.subnet_ids.map((id) => Number(id)) : [];
        const restricted = categories.length > 0 || nodes.length > 0 || subnetIds.length > 0;
        return {
            mode: restricted ? 'restricted' : 'all',
            scopes: { categories, nodes, subnet_ids: subnetIds },
        };
    }

    return {
        activeTab: 'ipam',
        sidebarOpen: false,
        dataMenuOpen: false,
        subnets: initialData.subnets || [],
        authUser: initialData.user || {},
        permissionGroups: initialData.permissionGroups || [],
        permissionShortLabels: initialData.permissionShortLabels || {},
        defaultNocPermissions: initialData.defaultNocPermissions || [],
        scopeOptions: initialData.scopeOptions || { categories: [], nodes: [], subnets: [] },
        lastSaved: initialData.lastSaved || '-',

        // IPAM Filters
        searchQuery: '',
        filterCategory: 'ALL',
        filterNode: 'ALL',
        showAuditNote: true,

        // Subnet Calculator State
        calcIp: '172.24.25.0',
        calcCidr: 24,
        splitTargetCidr: 30,

        // Drawer State
        drawerOpen: false,
        selectedSubnetId: null,
        drawerStatusFilter: 'ALL',
        editingHostId: null,
        hostForm: { ip: '', device: '', iface: '', status: 'Active', note: '' },

        // Modal Subnet State
        subnetModalOpen: false,
        editingSubnetId: null,
        subnetForm: { vlan: '', cidr: '', category: 'Management', node: '', description: '' },

        // Confirmation Dialog State
        showResetConfirm: false,
        subnetToDelete: null,

        // User & Template Management State (Admin Only)
        userSubTab: 'users',
        users: [],
        usersLoaded: false,
        usersLoading: false,
        userSearchQuery: '',
        userRoleFilter: 'ALL',
        userModalOpen: false,
        userModalTab: 'account',
        editingUserId: null,
        userToDelete: null,
        userFormError: '',
        userForm: {
            name: '',
            username: '',
            email: '',
            role: 'user',
            permission_template_id: '',
            is_active: true,
            expires_at: '',
            must_change_password: false,
            allowed_ips_text: '',
            password: '',
            password_confirmation: '',
            permissions: [],
            scope_mode: 'all',
            access_scopes: emptyScope(),
        },

        // Permission Templates State
        templates: [],
        templatesLoaded: false,
        templatesLoading: false,
        templateModalOpen: false,
        editingTemplateId: null,
        templateToDelete: null,
        templateFormError: '',
        templateForm: {
            name: '',
            description: '',
            permissions: [],
            scope_mode: 'all',
            access_scopes: emptyScope(),
        },

        // Activity Logs State
        activityLogs: [],
        activityLogsLoaded: false,
        activityLogsLoading: false,
        activityLogMeta: { current_page: 1, last_page: 1, per_page: 25, total: 0, from: 0, to: 0 },
        activityLogStats: { total: 0, today: 0, warnings: 0, auth_events: 0 },
        logFilters: {
            search: '',
            module: 'ALL',
            severity: 'ALL',
            date_from: '',
            date_to: '',
            page: 1,
        },
        selectedLog: null,
        purgeLogsModalOpen: false,
        purgeDays: 30,

        // Change Own Password Modal
        passwordModalOpen: false,
        passwordFormError: '',
        passwordForm: {
            current_password: '',
            password: '',
            password_confirmation: '',
        },

        // Busy & Toast State
        saving: false,
        toast: { show: false, message: '', type: 'info', timer: null },

        init() {
            if (!this.can('subnets.view') && this.can('calculator.use')) {
                this.activeTab = 'calculator';
            }

            if (this.authUser?.is_admin) {
                this.loadUsers();
                this.loadTemplates();
            }

            if (this.authUser?.must_change_password) {
                this.openPasswordModal();
            }
        },

        can(permission) {
            if (!this.authUser) return false;
            if (this.authUser.is_admin) return true;
            return Array.isArray(this.authUser.permissions) && this.authUser.permissions.includes(permission);
        },

        get totalPermissionCount() {
            return this.permissionGroups.reduce((acc, g) => acc + (g.permissions?.length || 0), 0);
        },

        touchTimestamp() {
            const now = new Date();
            this.lastSaved = now.toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
            });
        },

        notify(message, type = 'info') {
            if (this.toast.timer) clearTimeout(this.toast.timer);
            this.toast = { show: true, message, type, timer: null };
            this.toast.timer = setTimeout(() => {
                this.toast.show = false;
            }, 3500);
        },

        switchTab(tab) {
            if (tab === 'calculator' && !this.can('calculator.use')) {
                this.notify('Anda tidak memiliki izin mengakses Subnet Calculator.', 'warning');
                return;
            }
            if (tab === 'logs' && !this.can('logs.view')) {
                this.notify('Anda tidak memiliki izin mengakses Log Aktivitas.', 'warning');
                return;
            }
            if (tab === 'users' && !this.authUser?.is_admin) {
                this.notify('Hanya Admin yang dapat mengakses Kelola User.', 'warning');
                return;
            }
            this.activeTab = tab;
            this.sidebarOpen = false;
            this.dataMenuOpen = false;
            if (tab === 'users') {
                if (!this.usersLoaded) this.loadUsers();
                if (!this.templatesLoaded) this.loadTemplates();
            }
            if (tab === 'logs') {
                this.loadActivityLogs(1);
            }
        },

        get activePageMeta() {
            switch (this.activeTab) {
                case 'calculator':
                    return {
                        title: 'Subnet Calculator & VLSM',
                        subtitle: 'Hitung blok IPv4, wildcard mask, dan pecah segmen VLSM secara instan',
                    };
                case 'logs':
                    return {
                        title: 'Log Aktivitas & Audit Trail',
                        subtitle: 'Riwayat lengkap login, perubahan subnet/IP host, impor data, dan pengelolaan user',
                    };
                case 'users':
                    return {
                        title: 'Kelola User & Kredensial Kustom',
                        subtitle: 'Atur akun Admin/NOC, matriks izin granular, template kredensial, scope POP & keamanan login',
                    };
                default:
                    return {
                        title: 'IPAM Inventory',
                        subtitle: 'Inventaris Alamat IP, VLAN & Segmen Distribusi ISP',
                    };
            }
        },

        get hasActiveIpamFilters() {
            return (
                this.searchQuery.trim().length > 0 ||
                this.filterCategory !== 'ALL' ||
                this.filterNode !== 'ALL'
            );
        },

        resetIpamFilters() {
            this.searchQuery = '';
            this.filterCategory = 'ALL';
            this.filterNode = 'ALL';
        },

        // =====================================================================
        // SUBNET CALCULATOR & VLSM HELPER METHODS
        // =====================================================================
        get cidrOptions() {
            const list = [];
            for (let p = 8; p <= 32; p++) {
                list.push({ prefix: p, mask: this.intToIp(this.prefixToMaskInt(p)) });
            }
            return list;
        },

        ipToInt(ipStr) {
            const parts = (ipStr || '').trim().split('.');
            if (parts.length !== 4) return null;
            let num = 0;
            for (let i = 0; i < 4; i++) {
                if (!/^\d+$/.test(parts[i])) return null;
                const octet = Number(parts[i]);
                if (octet < 0 || octet > 255) return null;
                num = ((num << 8) | octet) >>> 0;
            }
            return num >>> 0;
        },

        intToIp(intVal) {
            const u = intVal >>> 0;
            return [(u >>> 24) & 255, (u >>> 16) & 255, (u >>> 8) & 255, u & 255].join('.');
        },

        prefixToMaskInt(prefix) {
            if (prefix === 0) return 0;
            return (0xffffffff << (32 - prefix)) >>> 0;
        },

        applyCalcPreset(prefix) {
            this.calcCidr = prefix;
            if (prefix < 32) {
                this.splitTargetCidr = Math.min(32, prefix + 2);
            }
        },

        get calcResult() {
            const ipInt = this.ipToInt(this.calcIp);
            const prefix = Number(this.calcCidr);
            if (ipInt === null || Number.isNaN(prefix) || prefix < 8 || prefix > 32) {
                return { valid: false };
            }

            const maskInt = this.prefixToMaskInt(prefix);
            const wildcardInt = (~maskInt) >>> 0;
            const networkInt = (ipInt & maskInt) >>> 0;
            const broadcastInt = (networkInt | wildcardInt) >>> 0;
            const totalIps = Math.pow(2, 32 - prefix);

            let firstUsable = '';
            let lastUsable = '';
            let usableHosts = 0;
            let broadcastLabel = this.intToIp(broadcastInt);
            let rfcNote = 'Standard Subnetting';

            if (prefix === 32) {
                firstUsable = this.intToIp(networkInt);
                lastUsable = this.intToIp(networkInt);
                usableHosts = 1;
                broadcastLabel = 'N/A (Host /32)';
                rfcNote = 'Single Host / Loopback (/32)';
            } else if (prefix === 31) {
                firstUsable = this.intToIp(networkInt);
                lastUsable = this.intToIp(broadcastInt);
                usableHosts = 2;
                broadcastLabel = 'N/A (RFC 3021)';
                rfcNote = 'Point-to-Point RFC 3021 (/31)';
            } else {
                firstUsable = this.intToIp((networkInt + 1) >>> 0);
                lastUsable = this.intToIp((broadcastInt - 1) >>> 0);
                usableHosts = Math.max(0, totalIps - 2);
                if (prefix === 30) rfcNote = 'Point-to-Point Link (/30)';
                else if (prefix === 29) rfcNote = 'Transit / Small Pool (/29)';
            }

            return {
                valid: true,
                prefix,
                networkInt,
                broadcastInt,
                network: this.intToIp(networkInt),
                networkCidr: `${this.intToIp(networkInt)}/${prefix}`,
                broadcast: broadcastLabel,
                mask: this.intToIp(maskInt),
                wildcard: this.intToIp(wildcardInt),
                firstUsable,
                lastUsable,
                totalIps,
                usableHosts,
                rfcNote,
            };
        },

        get availableSplitPrefixes() {
            const base = Number(this.calcCidr);
            const list = [];
            for (let p = base + 1; p <= 32; p++) {
                list.push(p);
            }
            if (list.length > 0 && !list.includes(this.splitTargetCidr)) {
                this.splitTargetCidr = list.includes(30) ? 30 : list[0];
            }
            return list;
        },

        get splitMeta() {
            const base = Number(this.calcCidr);
            const target = Number(this.splitTargetCidr);
            if (target <= base || target > 32) return { totalBlocks: 0, truncated: false };
            const totalBlocks = Math.pow(2, target - base);
            return {
                totalBlocks,
                truncated: totalBlocks > 256,
            };
        },

        get splitBlocks() {
            const res = this.calcResult;
            if (!res.valid) return [];
            const base = Number(this.calcCidr);
            const target = Number(this.splitTargetCidr);
            if (target <= base || target > 32) return [];

            const totalBlocks = Math.pow(2, target - base);
            const renderCount = Math.min(totalBlocks, 256);
            const step = Math.pow(2, 32 - target);
            const blocks = [];

            for (let i = 0; i < renderCount; i++) {
                const netInt = (res.networkInt + i * step) >>> 0;
                const bcastInt = (netInt + step - 1) >>> 0;
                let range = '';
                let broadcast = this.intToIp(bcastInt);

                if (target === 32) {
                    range = `${this.intToIp(netInt)} (Single Host)`;
                    broadcast = 'N/A';
                } else if (target === 31) {
                    range = `${this.intToIp(netInt)} - ${this.intToIp(bcastInt)}`;
                    broadcast = 'N/A (RFC 3021)';
                } else {
                    const first = this.intToIp((netInt + 1) >>> 0);
                    const last = this.intToIp((bcastInt - 1) >>> 0);
                    range = `${first} - ${last}`;
                }

                blocks.push({
                    index: i + 1,
                    cidr: `${this.intToIp(netInt)}/${target}`,
                    prefix: target,
                    range,
                    broadcast,
                });
            }
            return blocks;
        },

        sendCalculatedToIpam() {
            if (!this.can('subnets.create')) {
                this.notify('Anda tidak memiliki izin menambah Subnet.', 'warning');
                return;
            }
            const res = this.calcResult;
            if (!res.valid) return;
            const suggestedCategory = res.prefix >= 29 && res.prefix <= 31 ? 'PTP Transport' : 'Management';
            this.activeTab = 'ipam';
            this.editingSubnetId = null;
            this.subnetForm = {
                vlan: '',
                cidr: res.networkCidr,
                category: suggestedCategory,
                node: '',
                description: `Usable: ${res.firstUsable} - ${res.lastUsable} | Broadcast: ${res.broadcast}`,
            };
            this.subnetModalOpen = true;
        },

        sendSplitBlockToIpam(block) {
            if (!this.can('subnets.create')) {
                this.notify('Anda tidak memiliki izin menambah Subnet.', 'warning');
                return;
            }
            const suggestedCategory = block.prefix >= 29 && block.prefix <= 31 ? 'PTP Transport' : 'Management';
            this.activeTab = 'ipam';
            this.editingSubnetId = null;
            this.subnetForm = {
                vlan: '',
                cidr: block.cidr,
                category: suggestedCategory,
                node: '',
                description: `Alokasi dari ${this.calcResult.networkCidr} | Usable: ${block.range}`,
            };
            this.subnetModalOpen = true;
        },

        // =====================================================================
        // IPAM COMPUTED & HELPERS
        // =====================================================================
        get kpiStats() {
            let active = 0;
            let reserved = 0;
            let free = 0;
            const deviceSet = new Set();

            this.subnets.forEach((s) => {
                if (s.node) deviceSet.add(s.node);
                (s.hosts || []).forEach((h) => {
                    if (h.status === 'Active') active++;
                    else if (h.status === 'Reserved') reserved++;
                    else if (h.status === 'Free') free++;
                    if (h.device && h.status === 'Active') deviceSet.add(h.device);
                });
            });

            return { active, reserved, free, nodesCount: deviceSet.size };
        },

        get uniqueNodes() {
            const nodes = new Set();
            this.subnets.forEach((s) => {
                if (s.node) nodes.add(s.node);
            });
            return Array.from(nodes);
        },

        get filteredSubnets() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.subnets.filter((s) => {
                if (this.filterCategory !== 'ALL' && s.category !== this.filterCategory) return false;
                if (this.filterNode !== 'ALL' && s.node !== this.filterNode) return false;
                if (!q) return true;

                const inSubnet =
                    (s.vlan || '').toLowerCase().includes(q) ||
                    (s.cidr || '').toLowerCase().includes(q) ||
                    (s.node || '').toLowerCase().includes(q) ||
                    (s.category || '').toLowerCase().includes(q) ||
                    (s.description || '').toLowerCase().includes(q);

                const inHosts = (s.hosts || []).some(
                    (h) =>
                        (h.ip || '').toLowerCase().includes(q) ||
                        (h.device || '').toLowerCase().includes(q) ||
                        (h.iface || '').toLowerCase().includes(q) ||
                        (h.note || '').toLowerCase().includes(q)
                );

                return inSubnet || inHosts;
            });
        },

        get matchingHosts() {
            const q = this.searchQuery.trim().toLowerCase();
            if (!q) return [];
            const results = [];
            this.subnets.forEach((subnet) => {
                (subnet.hosts || []).forEach((host) => {
                    const match =
                        (host.ip || '').toLowerCase().includes(q) ||
                        (host.device || '').toLowerCase().includes(q) ||
                        (host.iface || '').toLowerCase().includes(q) ||
                        (host.note || '').toLowerCase().includes(q);
                    if (match) {
                        results.push({ subnet, host });
                    }
                });
            });
            return results;
        },

        get selectedSubnet() {
            return this.subnets.find((s) => s.id === this.selectedSubnetId) || null;
        },

        get filteredDrawerHosts() {
            if (!this.selectedSubnet) return [];
            if (this.drawerStatusFilter === 'ALL') return this.selectedSubnet.hosts || [];
            return (this.selectedSubnet.hosts || []).filter((h) => h.status === this.drawerStatusFilter);
        },

        getSubnetStats(subnet) {
            const hosts = subnet.hosts || [];
            const active = hosts.filter((h) => h.status === 'Active').length;
            const match = (subnet.cidr || '').match(/\/(\d{1,2})$/);
            if (match) {
                const prefix = parseInt(match[1], 10);
                if (prefix >= 8 && prefix <= 30) {
                    const usable = Math.pow(2, 32 - prefix) - 2;
                    const pct = usable > 0 ? Math.min(100, Math.round((active / usable) * 100)) : 0;
                    return { active, usable, capacityLabel: `/ ${usable} usable`, percent: pct };
                }
            }
            return {
                active,
                usable: null,
                capacityLabel: `${hosts.length} entry`,
                percent: hosts.length > 0 ? Math.min(100, Math.round((active / hosts.length) * 100)) : 0,
            };
        },

        categoryBadgeClass(category) {
            switch (category) {
                case 'Management':
                    return 'bg-sky-500/15 text-sky-300 border-sky-500/30';
                case 'PTP Transport':
                    return 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30';
                case 'PPPoE':
                    return 'bg-purple-500/15 text-purple-300 border-purple-500/30';
                case 'Local/Lab':
                    return 'bg-teal-500/15 text-teal-300 border-teal-500/30';
                default:
                    return 'bg-slate-700/40 text-slate-300 border-slate-600/40';
            }
        },

        statusBadgeClass(status) {
            switch (status) {
                case 'Active':
                    return 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30 hover:bg-emerald-500/25';
                case 'Reserved':
                    return 'bg-amber-500/15 text-amber-300 border-amber-500/30 hover:bg-amber-500/25';
                default:
                    return 'bg-slate-700/50 text-slate-300 border-slate-600/50 hover:bg-slate-700';
            }
        },

        // =====================================================================
        // DRAWER & HOST CRUD
        // =====================================================================
        openSubnetDrawer(subnetId) {
            this.selectedSubnetId = subnetId;
            this.drawerStatusFilter = 'ALL';
            this.resetHostForm();
            this.drawerOpen = true;
        },

        closeDrawer() {
            this.drawerOpen = false;
            this.editingHostId = null;
        },

        resetHostForm() {
            this.editingHostId = null;
            this.hostForm = { ip: '', device: '', iface: '', status: 'Active', note: '' };
        },

        editHost(host) {
            if (!this.can('hosts.update')) return;
            this.editingHostId = host.id;
            this.hostForm = { ...host };
        },

        async saveHost() {
            if (!this.selectedSubnet || this.saving) return;
            if (this.editingHostId && !this.can('hosts.update')) return;
            if (!this.editingHostId && !this.can('hosts.create')) return;

            const ipTrim = this.hostForm.ip.trim();
            const devTrim = this.hostForm.device.trim();
            if (!ipTrim || !devTrim) return;

            this.saving = true;
            try {
                const payload = {
                    ip: ipTrim,
                    device: devTrim,
                    iface: (this.hostForm.iface || '').trim(),
                    status: this.hostForm.status,
                    note: (this.hostForm.note || '').trim(),
                };

                if (this.editingHostId) {
                    const data = await apiRequest(`/api/hosts/${this.editingHostId}`, 'PUT', payload);
                    const idx = this.selectedSubnet.hosts.findIndex((h) => h.id === this.editingHostId);
                    if (idx !== -1) this.selectedSubnet.hosts[idx] = data.host;
                    this.notify(data.message || `IP ${ipTrim} diperbarui`, 'success');
                } else {
                    const data = await apiRequest(`/api/subnets/${this.selectedSubnet.id}/hosts`, 'POST', payload);
                    this.selectedSubnet.hosts.push(data.host);
                    this.notify(data.message || `IP ${ipTrim} ditambahkan`, 'success');
                }
                this.touchTimestamp();
                this.resetHostForm();
            } catch (err) {
                this.notify(err.message, 'error');
            } finally {
                this.saving = false;
            }
        },

        async deleteHost(hostId) {
            if (!this.selectedSubnet || !this.can('hosts.delete') || this.saving) return;
            this.saving = true;
            try {
                const data = await apiRequest(`/api/hosts/${hostId}`, 'DELETE');
                this.selectedSubnet.hosts = this.selectedSubnet.hosts.filter((h) => h.id !== hostId);
                if (this.editingHostId === hostId) this.resetHostForm();
                this.touchTimestamp();
                this.notify(data.message || 'Entri IP dihapus', 'warning');
            } catch (err) {
                this.notify(err.message, 'error');
            } finally {
                this.saving = false;
            }
        },

        async cycleHostStatus(host) {
            if (!this.can('hosts.cycle_status') || this.saving) return;
            try {
                const data = await apiRequest(`/api/hosts/${host.id}/cycle-status`, 'PATCH');
                host.status = data.host.status;
                this.touchTimestamp();
                this.notify(data.message || `Status ${host.ip} diubah ke ${host.status}`, 'info');
            } catch (err) {
                this.notify(err.message, 'error');
            }
        },

        // =====================================================================
        // SUBNET CRUD
        // =====================================================================
        openSubnetModal(subnet = null) {
            if (subnet && !this.can('subnets.update')) {
                this.notify('Anda tidak memiliki izin mengubah Subnet.', 'warning');
                return;
            }
            if (!subnet && !this.can('subnets.create')) {
                this.notify('Anda tidak memiliki izin menambah Subnet.', 'warning');
                return;
            }
            if (subnet) {
                this.editingSubnetId = subnet.id;
                this.subnetForm = {
                    vlan: subnet.vlan,
                    cidr: subnet.cidr,
                    category: subnet.category,
                    node: subnet.node,
                    description: subnet.description || '',
                };
            } else {
                this.editingSubnetId = null;
                this.subnetForm = { vlan: '', cidr: '', category: 'PTP Transport', node: '', description: '' };
            }
            this.subnetModalOpen = true;
        },

        async saveSubnet() {
            if (this.saving) return;
            if (this.editingSubnetId && !this.can('subnets.update')) return;
            if (!this.editingSubnetId && !this.can('subnets.create')) return;

            const vlanTrim = this.subnetForm.vlan.trim();
            const cidrTrim = this.subnetForm.cidr.trim();
            const nodeTrim = this.subnetForm.node.trim();
            if (!vlanTrim || !cidrTrim || !nodeTrim) return;

            this.saving = true;
            try {
                const payload = {
                    vlan: vlanTrim,
                    cidr: cidrTrim,
                    category: this.subnetForm.category,
                    node: nodeTrim,
                    description: (this.subnetForm.description || '').trim(),
                };

                if (this.editingSubnetId) {
                    const data = await apiRequest(`/api/subnets/${this.editingSubnetId}`, 'PUT', payload);
                    const idx = this.subnets.findIndex((s) => s.id === this.editingSubnetId);
                    if (idx !== -1) this.subnets[idx] = data.subnet;
                    this.notify(data.message || `Subnet ${vlanTrim} diperbarui`, 'success');
                } else {
                    const data = await apiRequest('/api/subnets', 'POST', payload);
                    this.subnets.push(data.subnet);
                    this.notify(data.message || `Subnet ${vlanTrim} ditambahkan`, 'success');
                }
                this.touchTimestamp();
                this.subnetModalOpen = false;
            } catch (err) {
                this.notify(err.message, 'error');
            } finally {
                this.saving = false;
            }
        },

        confirmDeleteSubnet(subnet) {
            if (!this.can('subnets.delete')) return;
            this.subnetToDelete = subnet;
        },

        async executeDeleteSubnet() {
            if (!this.subnetToDelete || !this.can('subnets.delete') || this.saving) return;
            const targetId = this.subnetToDelete.id;
            const deletedName = this.subnetToDelete.vlan;

            this.saving = true;
            try {
                const data = await apiRequest(`/api/subnets/${targetId}`, 'DELETE');
                if (this.selectedSubnetId === targetId) this.closeDrawer();
                this.subnets = this.subnets.filter((s) => s.id !== targetId);
                this.subnetToDelete = null;
                this.touchTimestamp();
                this.notify(data.message || `Subnet ${deletedName} telah dihapus`, 'warning');
            } catch (err) {
                this.notify(err.message, 'error');
            } finally {
                this.saving = false;
            }
        },

        async resetToDefault() {
            if (!this.can('data.reset_default') || this.saving) return;
            this.saving = true;
            try {
                const data = await apiRequest('/api/ipam/reset-default', 'POST');
                this.subnets = data.subnets;
                this.lastSaved = data.lastSaved || this.lastSaved;
                this.showResetConfirm = false;
                this.closeDrawer();
                this.notify(data.message || 'Data dikembalikan ke topologi awal ISP', 'info');
            } catch (err) {
                this.notify(err.message, 'error');
            } finally {
                this.saving = false;
            }
        },

        // =====================================================================
        // CLIPBOARD & EXPORT / IMPORT
        // =====================================================================
        copyToClipboard(text) {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard
                    .writeText(text)
                    .then(() => this.notify(`Disalin: ${text}`, 'success'))
                    .catch(() => this.fallbackCopy(text));
                return;
            }
            this.fallbackCopy(text);
        },

        fallbackCopy(text) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            try {
                document.execCommand('copy');
                this.notify(`Disalin: ${text}`, 'success');
            } catch (_) {
                this.notify('Gagal menyalin teks', 'error');
            }
            document.body.removeChild(textarea);
        },

        exportJSON() {
            if (!this.can('data.export')) return;
            const dataStr = JSON.stringify(this.subnets, null, 2);
            const blob = new Blob([dataStr], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            const dateTag = new Date().toISOString().slice(0, 10);
            a.href = url;
            a.download = `noc-ipam-backup-${dateTag}.json`;
            a.click();
            URL.revokeObjectURL(url);
            this.notify('Backup JSON berhasil diunduh', 'success');
        },

        importJSON(event) {
            if (!this.can('data.import')) return;
            const file = event.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = async (e) => {
                try {
                    const imported = JSON.parse(e.target.result);
                    if (Array.isArray(imported) && imported.length > 0 && imported[0].vlan) {
                        const data = await apiRequest('/api/ipam/import', 'POST', { subnets: imported });
                        this.subnets = data.subnets;
                        this.lastSaved = data.lastSaved || this.lastSaved;
                        this.closeDrawer();
                        this.notify(data.message || `Berhasil import ${imported.length} subnet dari JSON`, 'success');
                    } else {
                        this.notify('Format file JSON IPAM tidak valid', 'error');
                    }
                } catch (err) {
                    this.notify(err.message || 'Gagal membaca atau mengimport file JSON', 'error');
                }
                event.target.value = '';
            };
            reader.readAsText(file);
        },

        exportCSV() {
            if (!this.can('data.export')) return;
            const headers = ['VLAN', 'CIDR', 'Kategori', 'Node_POP', 'IP_Address', 'Perangkat', 'Interface', 'Status', 'Catatan_NOC'];
            const rows = [headers.join(',')];

            this.subnets.forEach((s) => {
                if (!s.hosts || s.hosts.length === 0) {
                    rows.push(
                        [
                            this.csvEscape(s.vlan),
                            this.csvEscape(s.cidr),
                            this.csvEscape(s.category),
                            this.csvEscape(s.node),
                            '',
                            '',
                            '',
                            '',
                            this.csvEscape(s.description),
                        ].join(',')
                    );
                } else {
                    s.hosts.forEach((h) => {
                        rows.push(
                            [
                                this.csvEscape(s.vlan),
                                this.csvEscape(s.cidr),
                                this.csvEscape(s.category),
                                this.csvEscape(s.node),
                                this.csvEscape(h.ip),
                                this.csvEscape(h.device),
                                this.csvEscape(h.iface),
                                this.csvEscape(h.status),
                                this.csvEscape(h.note),
                            ].join(',')
                        );
                    });
                }
            });

            const blob = new Blob([rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            const dateTag = new Date().toISOString().slice(0, 10);
            a.href = url;
            a.download = `noc-ipam-export-${dateTag}.csv`;
            a.click();
            URL.revokeObjectURL(url);
            this.notify('Laporan CSV berhasil diunduh', 'success');
        },

        csvEscape(val) {
            const str = String(val ?? '');
            if (str.includes(',') || str.includes('"') || str.includes('\n')) {
                return `"${str.replace(/"/g, '""')}"`;
            }
            return str;
        },

        // =====================================================================
        // USER MANAGEMENT & GRANULAR CREDENTIALS (ADMIN ONLY)
        // =====================================================================
        get filteredUsers() {
            const q = this.userSearchQuery.trim().toLowerCase();
            return this.users.filter((u) => {
                if (this.userRoleFilter !== 'ALL' && u.role !== this.userRoleFilter) return false;
                if (!q) return true;
                return (
                    (u.name || '').toLowerCase().includes(q) ||
                    (u.username || '').toLowerCase().includes(q) ||
                    (u.email || '').toLowerCase().includes(q) ||
                    (u.permission_template_name || '').toLowerCase().includes(q)
                );
            });
        },

        get userStats() {
            return {
                total: this.users.length,
                admins: this.users.filter((u) => u.role === 'admin').length,
                nocs: this.users.filter((u) => u.role === 'user').length,
                inactive: this.users.filter((u) => !u.is_active || u.is_expired).length,
            };
        },

        async loadUsers() {
            if (!this.authUser?.is_admin) return;
            this.usersLoading = true;
            try {
                const data = await apiRequest('/api/users', 'GET');
                this.users = data.users || [];
                this.usersLoaded = true;
            } catch (err) {
                this.notify(err.message, 'error');
            } finally {
                this.usersLoading = false;
            }
        },

        openUserModal(user = null) {
            if (!this.authUser?.is_admin) return;
            this.userFormError = '';
            this.userModalTab = 'account';

            if (user) {
                this.editingUserId = user.id;
                const parsedScope = normalizeScopeForForm(user.access_scopes);
                this.userForm = {
                    name: user.name,
                    username: user.username,
                    email: user.email,
                    role: user.role,
                    permission_template_id: user.permission_template_id ? String(user.permission_template_id) : '',
                    is_active: Boolean(user.is_active),
                    expires_at: user.expires_at_input || '',
                    must_change_password: Boolean(user.must_change_password),
                    allowed_ips_text: Array.isArray(user.allowed_ips) ? user.allowed_ips.join('\n') : '',
                    password: '',
                    password_confirmation: '',
                    permissions: Array.isArray(user.permissions) ? [...user.permissions] : [...this.defaultNocPermissions],
                    scope_mode: parsedScope.mode,
                    access_scopes: parsedScope.scopes,
                };
            } else {
                this.editingUserId = null;
                this.userForm = {
                    name: '',
                    username: '',
                    email: '',
                    role: 'user',
                    permission_template_id: '',
                    is_active: true,
                    expires_at: '',
                    must_change_password: false,
                    allowed_ips_text: '',
                    password: '',
                    password_confirmation: '',
                    permissions: [...this.defaultNocPermissions],
                    scope_mode: 'all',
                    access_scopes: emptyScope(),
                };
            }
            this.userModalOpen = true;
        },

        applyTemplateToUserForm(templateId) {
            if (!templateId) return;
            const tpl = this.templates.find((t) => String(t.id) === String(templateId));
            if (!tpl) return;
            this.userForm.permissions = Array.isArray(tpl.permissions) ? [...tpl.permissions] : [];
            const parsedScope = normalizeScopeForForm(tpl.access_scopes);
            this.userForm.scope_mode = parsedScope.mode;
            this.userForm.access_scopes = parsedScope.scopes;
            this.notify(`Template '${tpl.name}' diterapkan — Anda tetap bisa kustomisasi manual.`, 'info');
        },

        togglePermissionGroup(targetObj, group) {
            const keys = (group.permissions || []).map((p) => p.key);
            const allSelected = keys.every((k) => targetObj.permissions.includes(k));
            if (allSelected) {
                targetObj.permissions = targetObj.permissions.filter((k) => !keys.includes(k));
            } else {
                const set = new Set([...targetObj.permissions, ...keys]);
                targetObj.permissions = Array.from(set);
            }
        },

        isGroupFullySelected(targetObj, group) {
            const keys = (group.permissions || []).map((p) => p.key);
            return keys.length > 0 && keys.every((k) => targetObj.permissions.includes(k));
        },

        selectAllPermissions(targetObj, selectAll) {
            if (!selectAll) {
                targetObj.permissions = [];
                return;
            }
            const all = [];
            this.permissionGroups.forEach((g) => g.permissions.forEach((p) => all.push(p.key)));
            targetObj.permissions = all;
        },

        permissionShortLabel(key) {
            return this.permissionShortLabels[key] || key;
        },

        formatScopeSummary(scopes) {
            if (!scopes) return 'Semua Segmen';
            const parts = [];
            if (scopes.categories?.length) parts.push(`${scopes.categories.length} Kategori`);
            if (scopes.nodes?.length) parts.push(`${scopes.nodes.length} POP`);
            if (scopes.subnet_ids?.length) parts.push(`${scopes.subnet_ids.length} VLAN`);
            return parts.length > 0 ? parts.join(' • ') : 'Semua Segmen';
        },

        async saveUser() {
            if (!this.authUser?.is_admin || this.saving) return;
            this.userFormError = '';
            this.saving = true;

            try {
                const allowedIps = (this.userForm.allowed_ips_text || '')
                    .split(/[\n,;]+/)
                    .map((v) => v.trim())
                    .filter((v) => v.length > 0);

                const isAdmin = this.userForm.role === 'admin';
                const payload = {
                    name: this.userForm.name.trim(),
                    username: this.userForm.username.trim(),
                    email: this.userForm.email.trim(),
                    role: this.userForm.role,
                    permission_template_id: isAdmin || !this.userForm.permission_template_id
                        ? null
                        : Number(this.userForm.permission_template_id),
                    is_active: Boolean(this.userForm.is_active),
                    expires_at: isAdmin || !this.userForm.expires_at ? null : this.userForm.expires_at,
                    must_change_password: Boolean(this.userForm.must_change_password),
                    allowed_ips: isAdmin ? [] : allowedIps,
                    permissions: isAdmin ? [] : [...this.userForm.permissions],
                    access_scopes: isAdmin || this.userForm.scope_mode === 'all'
                        ? null
                        : {
                              categories: [...this.userForm.access_scopes.categories],
                              nodes: [...this.userForm.access_scopes.nodes],
                              subnet_ids: this.userForm.access_scopes.subnet_ids.map((id) => Number(id)),
                          },
                };

                if (this.userForm.password) {
                    payload.password = this.userForm.password;
                    payload.password_confirmation = this.userForm.password_confirmation;
                }

                if (this.editingUserId) {
                    const data = await apiRequest(`/api/users/${this.editingUserId}`, 'PUT', payload);
                    const idx = this.users.findIndex((u) => u.id === this.editingUserId);
                    if (idx !== -1) this.users[idx] = data.user;
                    if (data.user.id === this.authUser.id) {
                        this.authUser.name = data.user.name;
                        this.authUser.username = data.user.username;
                        this.authUser.email = data.user.email;
                    }
                    this.notify(data.message || 'User diperbarui', 'success');
                } else {
                    const data = await apiRequest('/api/users', 'POST', payload);
                    this.users.push(data.user);
                    this.notify(data.message || 'User berhasil dibuat', 'success');
                }

                this.userModalOpen = false;
                this.loadTemplates();
            } catch (err) {
                this.userFormError = err.message;
                this.userModalTab = 'account';
            } finally {
                this.saving = false;
            }
        },

        async revokeUserSessions(user) {
            if (!this.authUser?.is_admin || user.id === this.authUser.id || this.saving) return;
            this.saving = true;
            try {
                const data = await apiRequest(`/api/users/${user.id}/revoke-sessions`, 'POST');
                user.active_sessions_count = data.active_sessions_count ?? 0;
                this.notify(data.message || 'Sesi user diputus.', 'info');
            } catch (err) {
                this.notify(err.message, 'error');
            } finally {
                this.saving = false;
            }
        },

        confirmDeleteUser(user) {
            if (!this.authUser?.is_admin || user.id === this.authUser.id) return;
            this.userToDelete = user;
        },

        async executeDeleteUser() {
            if (!this.userToDelete || !this.authUser?.is_admin || this.saving) return;
            const targetId = this.userToDelete.id;
            this.saving = true;
            try {
                const data = await apiRequest(`/api/users/${targetId}`, 'DELETE');
                this.users = this.users.filter((u) => u.id !== targetId);
                this.userToDelete = null;
                this.loadTemplates();
                this.notify(data.message || 'User telah dihapus', 'warning');
            } catch (err) {
                this.notify(err.message, 'error');
            } finally {
                this.saving = false;
            }
        },

        // =====================================================================
        // PERMISSION TEMPLATES CRUD (ADMIN ONLY)
        // =====================================================================
        async loadTemplates() {
            if (!this.authUser?.is_admin) return;
            this.templatesLoading = true;
            try {
                const data = await apiRequest('/api/permission-templates', 'GET');
                this.templates = data.templates || [];
                this.templatesLoaded = true;
            } catch (err) {
                this.notify(err.message, 'error');
            } finally {
                this.templatesLoading = false;
            }
        },

        openTemplateModal(template = null) {
            if (!this.authUser?.is_admin) return;
            this.templateFormError = '';
            if (template) {
                this.editingTemplateId = template.id;
                const parsedScope = normalizeScopeForForm(template.access_scopes);
                this.templateForm = {
                    name: template.name,
                    description: template.description || '',
                    permissions: Array.isArray(template.permissions) ? [...template.permissions] : [],
                    scope_mode: parsedScope.mode,
                    access_scopes: parsedScope.scopes,
                };
            } else {
                this.editingTemplateId = null;
                this.templateForm = {
                    name: '',
                    description: '',
                    permissions: [...this.defaultNocPermissions],
                    scope_mode: 'all',
                    access_scopes: emptyScope(),
                };
            }
            this.templateModalOpen = true;
        },

        async saveTemplate() {
            if (!this.authUser?.is_admin || this.saving) return;
            this.templateFormError = '';
            this.saving = true;
            try {
                const payload = {
                    name: this.templateForm.name.trim(),
                    description: (this.templateForm.description || '').trim(),
                    permissions: [...this.templateForm.permissions],
                    access_scopes: this.templateForm.scope_mode === 'all'
                        ? null
                        : {
                              categories: [...this.templateForm.access_scopes.categories],
                              nodes: [...this.templateForm.access_scopes.nodes],
                              subnet_ids: this.templateForm.access_scopes.subnet_ids.map((id) => Number(id)),
                          },
                };

                if (this.editingTemplateId) {
                    const data = await apiRequest(`/api/permission-templates/${this.editingTemplateId}`, 'PUT', payload);
                    const idx = this.templates.findIndex((t) => t.id === this.editingTemplateId);
                    if (idx !== -1) this.templates[idx] = data.template;
                    this.notify(data.message || 'Template diperbarui', 'success');
                } else {
                    const data = await apiRequest('/api/permission-templates', 'POST', payload);
                    this.templates.push(data.template);
                    this.notify(data.message || 'Template dibuat', 'success');
                }
                this.templateModalOpen = false;
            } catch (err) {
                this.templateFormError = err.message;
            } finally {
                this.saving = false;
            }
        },

        confirmDeleteTemplate(template) {
            if (!this.authUser?.is_admin || template.is_system) return;
            this.templateToDelete = template;
        },

        async executeDeleteTemplate() {
            if (!this.templateToDelete || !this.authUser?.is_admin || this.saving) return;
            const targetId = this.templateToDelete.id;
            this.saving = true;
            try {
                const data = await apiRequest(`/api/permission-templates/${targetId}`, 'DELETE');
                this.templates = this.templates.filter((t) => t.id !== targetId);
                this.templateToDelete = null;
                this.notify(data.message || 'Template dihapus', 'warning');
            } catch (err) {
                this.notify(err.message, 'error');
            } finally {
                this.saving = false;
            }
        },

        // =====================================================================
        // ACTIVITY LOGS & AUDIT TRAIL
        // =====================================================================
        get hasActiveLogFilters() {
            return (
                this.logFilters.search.trim().length > 0 ||
                this.logFilters.module !== 'ALL' ||
                this.logFilters.severity !== 'ALL' ||
                this.logFilters.date_from !== '' ||
                this.logFilters.date_to !== ''
            );
        },

        buildLogQueryParams(page = null) {
            const params = new URLSearchParams();
            if (this.logFilters.search.trim()) params.set('search', this.logFilters.search.trim());
            if (this.logFilters.module !== 'ALL') params.set('module', this.logFilters.module);
            if (this.logFilters.severity !== 'ALL') params.set('severity', this.logFilters.severity);
            if (this.logFilters.date_from) params.set('date_from', this.logFilters.date_from);
            if (this.logFilters.date_to) params.set('date_to', this.logFilters.date_to);
            if (page !== null) params.set('page', String(page));
            return params.toString();
        },

        async loadActivityLogs(page = 1) {
            if (!this.can('logs.view')) return;
            this.logFilters.page = page;
            this.activityLogsLoading = true;
            try {
                const qs = this.buildLogQueryParams(page);
                const data = await apiRequest(`/api/activity-logs?${qs}`, 'GET');
                this.activityLogs = data.logs || [];
                this.activityLogMeta = data.meta || this.activityLogMeta;
                this.activityLogStats = data.stats || this.activityLogStats;
                this.activityLogsLoaded = true;
            } catch (err) {
                this.notify(err.message, 'error');
            } finally {
                this.activityLogsLoading = false;
            }
        },

        resetLogFilters() {
            this.logFilters = {
                search: '',
                module: 'ALL',
                severity: 'ALL',
                date_from: '',
                date_to: '',
                page: 1,
            };
            this.loadActivityLogs(1);
        },

        exportActivityLogsCsv() {
            if (!this.can('logs.view')) return;
            const qs = this.buildLogQueryParams(null);
            window.location.href = `/api/activity-logs/export-csv${qs ? `?${qs}` : ''}`;
        },

        async purgeActivityLogs() {
            if (!this.authUser?.is_admin || this.saving) return;
            this.saving = true;
            try {
                const data = await apiRequest('/api/activity-logs/purge', 'DELETE', {
                    days: Number(this.purgeDays),
                });
                this.purgeLogsModalOpen = false;
                this.notify(data.message || 'Log aktivitas berhasil dibersihkan.', 'warning');
                await this.loadActivityLogs(1);
            } catch (err) {
                this.notify(err.message, 'error');
            } finally {
                this.saving = false;
            }
        },

        logModuleLabel(module) {
            switch (module) {
                case 'auth':
                    return 'Auth';
                case 'subnet':
                    return 'Subnet';
                case 'host':
                    return 'IP Host';
                case 'data':
                    return 'Data';
                case 'user':
                    return 'User';
                case 'template':
                    return 'Template';
                default:
                    return module || '-';
            }
        },

        logModuleBadgeClass(module) {
            switch (module) {
                case 'auth':
                    return 'bg-sky-500/15 text-sky-300 border-sky-500/30';
                case 'subnet':
                    return 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30';
                case 'host':
                    return 'bg-teal-500/15 text-teal-300 border-teal-500/30';
                case 'data':
                    return 'bg-purple-500/15 text-purple-300 border-purple-500/30';
                case 'user':
                    return 'bg-amber-500/15 text-amber-300 border-amber-500/30';
                case 'template':
                    return 'bg-pink-500/15 text-pink-300 border-pink-500/30';
                default:
                    return 'bg-slate-700/40 text-slate-300 border-slate-600/40';
            }
        },

        logSeverityBadgeClass(severity) {
            switch (severity) {
                case 'success':
                    return 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30';
                case 'warning':
                    return 'bg-amber-500/15 text-amber-300 border-amber-500/30';
                case 'danger':
                    return 'bg-rose-500/15 text-rose-300 border-rose-500/30';
                default:
                    return 'bg-slate-700/50 text-slate-300 border-slate-600/50';
            }
        },

        // =====================================================================
        // OWN PASSWORD CHANGE
        // =====================================================================
        openPasswordModal() {
            this.passwordFormError = '';
            this.passwordForm = { current_password: '', password: '', password_confirmation: '' };
            this.passwordModalOpen = true;
        },

        closePasswordModal() {
            if (this.authUser?.must_change_password) return;
            this.passwordModalOpen = false;
        },

        async saveOwnPassword() {
            if (this.saving) return;
            this.passwordFormError = '';
            this.saving = true;
            try {
                const data = await apiRequest('/api/profile/password', 'PUT', this.passwordForm);
                this.authUser.must_change_password = false;
                this.passwordModalOpen = false;
                this.notify(data.message || 'Password berhasil diperbarui', 'success');
            } catch (err) {
                this.passwordFormError = err.message;
            } finally {
                this.saving = false;
            }
        },
    };
}
