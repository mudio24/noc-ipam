    <!-- ===================================================================== -->
    <!-- TAB 4: LOG AKTIVITAS & AUDIT TRAIL                                    -->
    <!-- ===================================================================== -->
    <div x-show="activeTab === 'logs' && can('logs.view')" x-cloak class="space-y-5">

      <!-- KPI Strip -->
      <section class="grid grid-cols-2 xl:grid-cols-4 gap-3.5 sm:gap-4">
        <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-sky-500/30 p-4 sm:p-5 flex items-center justify-between transition">
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Total Log</p>
            <p class="text-2xl sm:text-3xl font-bold text-white font-mono mt-1.5" x-text="activityLogStats.total"></p>
            <p class="text-[11px] text-slate-400 mt-1">Riwayat terekam</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-sky-500/10 border border-sky-500/20 flex items-center justify-center text-sky-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          </div>
        </div>

        <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-emerald-500/30 p-4 sm:p-5 flex items-center justify-between transition">
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Hari Ini</p>
            <p class="text-2xl sm:text-3xl font-bold text-emerald-400 font-mono mt-1.5" x-text="activityLogStats.today"></p>
            <p class="text-[11px] text-slate-400 mt-1">Aktivitas sejak 00:00</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
          </div>
        </div>

        <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-amber-500/30 p-4 sm:p-5 flex items-center justify-between transition">
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Peringatan / Hapus</p>
            <p class="text-2xl sm:text-3xl font-bold text-amber-400 font-mono mt-1.5" x-text="activityLogStats.warnings"></p>
            <p class="text-[11px] text-slate-400 mt-1">Warning &amp; aksi destruktif</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
          </div>
        </div>

        <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-indigo-500/30 p-4 sm:p-5 flex items-center justify-between transition">
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Event Auth</p>
            <p class="text-2xl sm:text-3xl font-bold text-indigo-400 font-mono mt-1.5" x-text="activityLogStats.auth_events"></p>
            <p class="text-[11px] text-slate-400 mt-1">Login, logout &amp; password</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-indigo-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
          </div>
        </div>
      </section>

      <!-- Main Log Table Card -->
      <section class="rounded-2xl bg-noc-card border border-noc-border overflow-hidden shadow-xl">
        <!-- Filter Toolbar -->
        <div class="p-4 sm:px-5 sm:py-4 border-b border-noc-border space-y-3.5">
          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
              <h3 class="text-sm sm:text-base font-semibold text-white">Riwayat Log Aktivitas</h3>
              <p class="text-xs text-slate-400">Audit real-time setiap perubahan subnet, IP host, impor data, autentikasi, dan manajemen user</p>
            </div>
            <div class="flex items-center gap-2">
              <button x-show="hasActiveLogFilters" x-cloak @click="resetLogFilters()"
                      class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-[11px] font-medium text-sky-300 transition">
                Reset Filter
              </button>
              <span x-show="activityLogsLoading" class="text-xs font-mono text-sky-400">Memuat...</span>
              <span class="px-2.5 py-1 rounded-lg bg-noc-bg border border-noc-border text-xs font-mono text-slate-400">
                <span class="text-white font-semibold" x-text="activityLogMeta.total"></span> entri
              </span>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
            <!-- Search -->
            <div class="md:col-span-4 relative">
              <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
              </div>
              <input type="text" x-model="logFilters.search" @input.debounce.350ms="loadActivityLogs(1)"
                     placeholder="Cari pelaku, IP, VLAN, atau keterangan..."
                     class="w-full pl-10 pr-4 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs sm:text-sm text-white placeholder-slate-500 focus:outline-none focus:border-sky-500 transition" />
            </div>

            <!-- Module -->
            <div class="md:col-span-2">
              <select x-model="logFilters.module" @change="loadActivityLogs(1)"
                      class="w-full px-3 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs sm:text-sm text-slate-200 focus:outline-none focus:border-sky-500 transition">
                <option value="ALL">Semua Modul</option>
                <option value="auth">Auth (Login/PW)</option>
                <option value="subnet">Subnet &amp; VLAN</option>
                <option value="host">IP Host</option>
                <option value="data">Data &amp; Reset</option>
                <option value="user">User</option>
                <option value="template">Template</option>
              </select>
            </div>

            <!-- Severity -->
            <div class="md:col-span-2">
              <select x-model="logFilters.severity" @change="loadActivityLogs(1)"
                      class="w-full px-3 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs sm:text-sm text-slate-200 focus:outline-none focus:border-sky-500 transition">
                <option value="ALL">Semua Level</option>
                <option value="info">Info</option>
                <option value="success">Success</option>
                <option value="warning">Warning</option>
                <option value="danger">Danger</option>
              </select>
            </div>

            <!-- Date From -->
            <div class="md:col-span-2">
              <input type="date" x-model="logFilters.date_from" @change="loadActivityLogs(1)" title="Dari Tanggal"
                     class="w-full px-3 py-2 rounded-xl bg-noc-bg border border-noc-border font-mono text-xs text-slate-200 focus:outline-none focus:border-sky-500 transition" />
            </div>

            <!-- Date To -->
            <div class="md:col-span-2">
              <input type="date" x-model="logFilters.date_to" @change="loadActivityLogs(1)" title="Sampai Tanggal"
                     class="w-full px-3 py-2 rounded-xl bg-noc-bg border border-noc-border font-mono text-xs text-slate-200 focus:outline-none focus:border-sky-500 transition" />
            </div>
          </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-noc-bg/70 border-b border-noc-border text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                <th class="py-3 pl-4 pr-3">Waktu</th>
                <th class="py-3 px-3">Pelaku &amp; IP</th>
                <th class="py-3 px-3">Modul &amp; Aksi</th>
                <th class="py-3 px-3">Objek &amp; Keterangan</th>
                <th class="py-3 pl-3 pr-4 text-right">Detail</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-noc-border/80 text-xs sm:text-sm">
              <template x-for="log in activityLogs" :key="log.id">
                <tr @click="selectedLog = log" class="cursor-pointer hover:bg-noc-panel/70 transition-colors">
                  <td class="py-3 pl-4 pr-3 whitespace-nowrap">
                    <p class="font-mono text-xs text-white" x-text="log.created_at"></p>
                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="log.created_at_human"></p>
                  </td>

                  <td class="py-3 px-3 whitespace-nowrap">
                    <div class="flex items-center gap-1.5">
                      <span class="font-semibold text-slate-100 text-xs" x-text="log.actor_name"></span>
                      <span x-show="log.actor_role" class="px-1.5 py-0.5 rounded text-[10px] font-mono border"
                            :class="log.actor_role === 'admin' ? 'bg-amber-500/15 text-amber-300 border-amber-500/30' : 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30'"
                            x-text="log.actor_role === 'admin' ? 'admin' : 'noc'"></span>
                    </div>
                    <p class="text-[11px] font-mono text-slate-400 mt-0.5">
                      <span x-show="log.actor_username" x-text="'@' + log.actor_username + ' • '"></span>
                      <span x-text="log.ip_address || '-'"></span>
                    </p>
                  </td>

                  <td class="py-3 px-3 whitespace-nowrap">
                    <div class="flex items-center gap-1.5">
                      <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border"
                            :class="logModuleBadgeClass(log.module)"
                            x-text="logModuleLabel(log.module)"></span>
                      <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-mono border"
                            :class="logSeverityBadgeClass(log.severity)"
                            x-text="log.action"></span>
                    </div>
                  </td>

                  <td class="py-3 px-3 max-w-md">
                    <p x-show="log.subject_label" class="font-mono text-xs font-semibold text-sky-300 truncate" x-text="log.subject_label"></p>
                    <p class="text-xs text-slate-300 line-clamp-2" x-text="log.description"></p>
                  </td>

                  <td class="py-3 pl-3 pr-4 whitespace-nowrap text-right" @click.stop>
                    <button @click="selectedLog = log"
                            class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium transition">
                      Detail
                    </button>
                  </td>
                </tr>
              </template>

              <tr x-show="activityLogs.length === 0 && !activityLogsLoading" x-cloak>
                <td colspan="5" class="py-12 text-center text-xs text-slate-400">
                  Belum ada catatan aktivitas yang cocok dengan filter saat ini.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination Footer -->
        <div x-show="activityLogMeta.total > 0"
             class="px-4 py-3 bg-noc-bg/60 border-t border-noc-border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-slate-400">
          <p>
            Menampilkan <span class="font-mono text-white" x-text="activityLogMeta.from || 0"></span> – <span class="font-mono text-white" x-text="activityLogMeta.to || 0"></span>
            dari <span class="font-mono text-white" x-text="activityLogMeta.total"></span> entri
          </p>
          <div class="flex items-center gap-1.5">
            <button @click="loadActivityLogs(activityLogMeta.current_page - 1)"
                    :disabled="activityLogMeta.current_page <= 1 || activityLogsLoading"
                    class="px-3 py-1.5 rounded-lg bg-noc-card hover:bg-noc-panel border border-noc-border text-slate-200 disabled:opacity-40 disabled:cursor-not-allowed transition">
              Sebelumnya
            </button>
            <span class="px-2.5 py-1.5 font-mono text-slate-300">
              Hal <span class="text-white font-semibold" x-text="activityLogMeta.current_page"></span> / <span x-text="activityLogMeta.last_page"></span>
            </span>
            <button @click="loadActivityLogs(activityLogMeta.current_page + 1)"
                    :disabled="activityLogMeta.current_page >= activityLogMeta.last_page || activityLogsLoading"
                    class="px-3 py-1.5 rounded-lg bg-noc-card hover:bg-noc-panel border border-noc-border text-slate-200 disabled:opacity-40 disabled:cursor-not-allowed transition">
              Berikutnya
            </button>
          </div>
        </div>
      </section>

    </div>
