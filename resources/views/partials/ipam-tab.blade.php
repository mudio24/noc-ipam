    <!-- ===================================================================== -->
    <!-- TAB 1: IPAM INVENTORY                                                 -->
    <!-- ===================================================================== -->
    <div x-show="activeTab === 'ipam'" class="space-y-5">

      <!-- Scope Restricted Notice -->
      <div x-show="authUser.has_restricted_scope" x-cloak
           class="rounded-xl bg-indigo-950/30 border border-indigo-500/30 px-4 py-2.5 flex items-center gap-2.5 text-xs text-indigo-200">
        <svg class="w-4 h-4 text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>Ruang lingkup akun Anda dibatasi (<span class="font-mono font-semibold text-indigo-300" x-text="formatScopeSummary(authUser.access_scopes)"></span>). Hanya segmen yang diizinkan yang ditampilkan.</span>
      </div>

      <!-- Compact Audit Alert Strip -->
      <div x-show="showAuditNote"
           class="rounded-xl bg-amber-950/20 border border-amber-500/25 border-l-4 border-l-amber-400 px-4 py-3 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
          <p class="text-xs text-slate-300 leading-relaxed">
            <span class="font-semibold text-amber-300">Audit Topologi (VLAN 114):</span>
            Link PTP <span class="font-mono text-amber-200">172.24.25.0/30</span> (<span class="text-white font-medium">RO ROUTING DIST BISNIS</span> &harr; <span class="text-white font-medium">POP Caswan</span>) pastikan prefix Distribusi Bisnis disamakan dari <span class="font-mono text-rose-400">/24</span> ke <span class="font-mono text-emerald-400">/30</span>.
          </p>
        </div>
        <button @click="showAuditNote = false" title="Tutup catatan" class="text-slate-400 hover:text-white p-1 rounded-lg shrink-0 transition">
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <!-- KPI Summary Cards -->
      <section class="grid grid-cols-2 xl:grid-cols-4 gap-3.5 sm:gap-4">
        <!-- Total Subnet / VLAN -->
        <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-sky-500/30 p-4 sm:p-5 flex items-center justify-between transition">
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Subnet &amp; VLAN</p>
            <p class="text-2xl sm:text-3xl font-bold text-white font-mono mt-1.5" x-text="subnets.length"></p>
            <p class="text-[11px] text-slate-400 mt-1">Segmen jaringan terdata</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-sky-500/10 border border-sky-500/20 flex items-center justify-center text-sky-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
          </div>
        </div>

        <!-- Total IP Active -->
        <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-emerald-500/30 p-4 sm:p-5 flex items-center justify-between transition">
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">IP Active</p>
            <p class="text-2xl sm:text-3xl font-bold text-emerald-400 font-mono mt-1.5" x-text="kpiStats.active"></p>
            <p class="text-[11px] text-slate-400 mt-1">Host terpakai &amp; online</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          </div>
        </div>

        <!-- Total IP Reserved / Free -->
        <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-amber-500/30 p-4 sm:p-5 flex items-center justify-between transition">
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Reserved / Free</p>
            <div class="flex items-baseline gap-1.5 mt-1.5">
              <span class="text-2xl sm:text-3xl font-bold text-amber-400 font-mono" x-text="kpiStats.reserved"></span>
              <span class="text-slate-600 font-mono">/</span>
              <span class="text-xl sm:text-2xl font-bold text-slate-300 font-mono" x-text="kpiStats.free"></span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Cadangan &amp; slot tersedia</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
          </div>
        </div>

        <!-- Jumlah Node / POP -->
        <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-indigo-500/30 p-4 sm:p-5 flex items-center justify-between transition">
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Node &amp; POP</p>
            <p class="text-2xl sm:text-3xl font-bold text-indigo-400 font-mono mt-1.5" x-text="kpiStats.nodesCount"></p>
            <p class="text-[11px] text-slate-400 mt-1">Router, Switch CRS &amp; POP</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-indigo-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
          </div>
        </div>
      </section>

      <!-- Main Table Card with Integrated Filter Toolbar -->
      <section class="rounded-2xl bg-noc-card border border-noc-border overflow-hidden shadow-xl">
        <!-- Toolbar Header -->
        <div class="p-4 sm:px-5 sm:py-4 border-b border-noc-border space-y-3.5">
          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
              <h3 class="text-sm sm:text-base font-semibold text-white">Daftar Subnet &amp; VLAN Distribusi</h3>
              <p class="text-xs text-slate-400">Klik baris mana saja untuk melihat atau mengelola daftar IP host di dalamnya</p>
            </div>
            <div class="flex items-center gap-2">
              <button x-show="hasActiveIpamFilters" x-cloak @click="resetIpamFilters()"
                      class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-[11px] font-medium text-sky-300 transition">
                Reset Filter
              </button>
              <span class="px-2.5 py-1 rounded-lg bg-noc-bg border border-noc-border text-xs font-mono text-slate-400">
                <span class="text-white font-semibold" x-text="filteredSubnets.length"></span> / <span x-text="subnets.length"></span> subnet
              </span>
            </div>
          </div>

          <!-- Search & Filter Inputs -->
          <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
            <div class="md:col-span-6 relative">
              <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
              </div>
              <input type="text" x-model.debounce.150ms="searchQuery"
                     placeholder="Cari IP (10.10.2.4), VLAN (114), Router (AWIK, CRS), atau catatan..."
                     class="w-full pl-10 pr-9 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs sm:text-sm text-white placeholder-slate-500 focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition" />
              <button x-show="searchQuery" @click="searchQuery = ''"
                      class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-white">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
              </button>
            </div>

            <div class="md:col-span-3">
              <select x-model="filterCategory"
                      class="w-full px-3 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs sm:text-sm text-slate-200 focus:outline-none focus:border-sky-500 transition">
                <option value="ALL">Semua Kategori Segmen</option>
                <option value="Management">Management</option>
                <option value="PTP Transport">PTP Transport</option>
                <option value="PPPoE">PPPoE</option>
                <option value="Local/Lab">Local/Lab</option>
              </select>
            </div>

            <div class="md:col-span-3">
              <select x-model="filterNode"
                      class="w-full px-3 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs sm:text-sm text-slate-200 focus:outline-none focus:border-sky-500 transition">
                <option value="ALL">Semua Node / POP</option>
                <template x-for="node in uniqueNodes" :key="node">
                  <option :value="node" x-text="node"></option>
                </template>
              </select>
            </div>
          </div>

          <!-- Quick Host Search Matches -->
          <div x-show="searchQuery.trim().length > 0 && matchingHosts.length > 0" x-cloak
               class="pt-3 border-t border-noc-border/80">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-semibold uppercase tracking-wider text-sky-400">
                Kecocokan Langsung Host IP (<span x-text="matchingHosts.length"></span>)
              </span>
              <span class="text-[11px] text-slate-400">Klik kartu untuk buka drawer IP</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
              <template x-for="item in matchingHosts.slice(0, 6)" :key="item.host.id">
                <div @click="openSubnetDrawer(item.subnet.id)"
                     class="cursor-pointer p-2.5 rounded-xl bg-noc-bg/90 hover:bg-noc-panel border border-noc-border hover:border-sky-500/40 flex items-center justify-between gap-2 transition">
                  <div class="min-w-0">
                    <div class="flex items-center gap-2">
                      <span class="font-mono text-xs font-semibold text-sky-300" x-text="item.host.ip"></span>
                      <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 font-mono" x-text="item.subnet.vlan"></span>
                    </div>
                    <p class="text-xs font-medium text-white truncate mt-0.5" x-text="item.host.device"></p>
                    <p class="text-[11px] text-slate-400 truncate" x-text="item.host.note || item.host.iface"></p>
                  </div>
                  <button @click.stop="copyToClipboard(item.host.ip)" title="Salin IP"
                          class="p-1.5 rounded-lg bg-slate-800/80 hover:bg-sky-500/20 text-slate-300 hover:text-sky-300 shrink-0 transition">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                  </button>
                </div>
              </template>
            </div>
          </div>
        </div>

        <!-- Subnet Table -->
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-noc-bg/70 border-b border-noc-border text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                <th class="py-3 pl-4 pr-3">VLAN ID</th>
                <th class="py-3 px-3">Subnet / CIDR</th>
                <th class="py-3 px-3">Kategori</th>
                <th class="py-3 px-3">Node / POP</th>
                <th class="py-3 px-3">Utilisasi Host</th>
                <th class="py-3 px-3">Keterangan Segmen</th>
                <th class="py-3 pl-3 pr-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-noc-border/80 text-sm">
              <template x-for="subnet in filteredSubnets" :key="subnet.id">
                <tr @click="openSubnetDrawer(subnet.id)"
                    class="group cursor-pointer hover:bg-noc-panel/70 transition-colors">
                  <td class="py-3 pl-4 pr-3 whitespace-nowrap">
                    <span class="inline-flex items-center px-2 py-1 rounded-lg font-mono text-xs font-semibold bg-slate-800/90 text-sky-300 border border-slate-700/80"
                          x-text="subnet.vlan"></span>
                  </td>

                  <td class="py-3 px-3 whitespace-nowrap">
                    <div class="flex items-center gap-1.5">
                      <span class="font-mono text-xs font-semibold text-white group-hover:text-sky-300 transition" x-text="subnet.cidr"></span>
                      <button @click.stop="copyToClipboard(subnet.cidr)" title="Salin CIDR"
                              class="opacity-0 group-hover:opacity-100 p-1 rounded hover:bg-slate-700 text-slate-400 hover:text-white transition">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                      </button>
                    </div>
                  </td>

                  <td class="py-3 px-3 whitespace-nowrap">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium border"
                          :class="categoryBadgeClass(subnet.category)"
                          x-text="subnet.category"></span>
                  </td>

                  <td class="py-3 px-3 max-w-[160px] xl:max-w-[200px]">
                    <p class="text-slate-200 font-medium text-xs truncate" :title="subnet.node" x-text="subnet.node"></p>
                  </td>

                  <td class="py-3 px-3 whitespace-nowrap">
                    <div class="w-28 xl:w-32 space-y-1.5">
                      <div class="flex items-center justify-between text-[11px] font-mono">
                        <span class="text-emerald-400 font-semibold" x-text="getSubnetStats(subnet).active + ' Active'"></span>
                        <span class="text-slate-400" x-text="getSubnetStats(subnet).capacityLabel"></span>
                      </div>
                      <div class="w-full h-1.5 rounded-full bg-slate-800 overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-300"
                             :class="getSubnetStats(subnet).percent >= 90 ? 'bg-amber-400' : 'bg-emerald-400'"
                             :style="'width: ' + getSubnetStats(subnet).percent + '%'"></div>
                      </div>
                    </div>
                  </td>

                  <td class="py-3 px-3 max-w-[160px] xl:max-w-[240px]">
                    <p class="text-xs text-slate-300 truncate" :title="subnet.description" x-text="subnet.description"></p>
                  </td>

                  <td class="py-3 pl-3 pr-4 whitespace-nowrap text-right" @click.stop>
                    <div class="inline-flex items-center gap-1">
                      <button @click="openSubnetDrawer(subnet.id)" title="Detail IP Host"
                              class="px-2.5 py-1 rounded-lg bg-sky-500/10 hover:bg-sky-500/20 text-sky-400 border border-sky-500/20 text-xs font-medium transition">
                        Detail IP
                      </button>
                      <button x-show="can('subnets.update')" @click="openSubnetModal(subnet)" title="Edit Subnet"
                              class="p-1.5 rounded-lg hover:bg-slate-700/70 text-slate-400 hover:text-white transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                      </button>
                      <button x-show="can('subnets.delete')" @click="confirmDeleteSubnet(subnet)" title="Hapus Subnet"
                              class="p-1.5 rounded-lg hover:bg-rose-500/20 text-slate-400 hover:text-rose-400 transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                      </button>
                    </div>
                  </td>
                </tr>
              </template>

              <tr x-show="filteredSubnets.length === 0" x-cloak>
                <td colspan="7" class="py-12 px-4 text-center">
                  <p class="text-sm font-medium text-slate-300">Tidak ada subnet atau IP yang cocok dengan filter saat ini.</p>
                  <button @click="resetIpamFilters()"
                          class="mt-3 px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs text-sky-400 font-medium transition">
                    Reset Filter Pencarian
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

    </div>
