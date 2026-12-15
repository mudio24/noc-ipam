    <!-- ===================================================================== -->
    <!-- TAB 3: KELOLA USER & KREDENSIAL KUSTOM (KHUSUS ADMIN)                 -->
    <!-- ===================================================================== -->
    <div x-show="activeTab === 'users' && authUser.is_admin" x-cloak class="space-y-5">

      <!-- KPI User Strip -->
      <section class="grid grid-cols-2 xl:grid-cols-4 gap-3.5 sm:gap-4">
        <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-sky-500/30 p-4 sm:p-5 flex items-center justify-between transition">
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Total User</p>
            <p class="text-2xl sm:text-3xl font-bold text-white font-mono mt-1.5" x-text="userStats.total"></p>
            <p class="text-[11px] text-slate-400 mt-1">Akun terdaftar</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-sky-500/10 border border-sky-500/20 flex items-center justify-center text-sky-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
          </div>
        </div>

        <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-amber-500/30 p-4 sm:p-5 flex items-center justify-between transition">
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Admin (admin)</p>
            <p class="text-2xl sm:text-3xl font-bold text-amber-400 font-mono mt-1.5" x-text="userStats.admins"></p>
            <p class="text-[11px] text-slate-400 mt-1">Otoritas penuh sistem</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
          </div>
        </div>

        <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-indigo-500/30 p-4 sm:p-5 flex items-center justify-between transition">
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">NOC (user)</p>
            <p class="text-2xl sm:text-3xl font-bold text-indigo-400 font-mono mt-1.5" x-text="userStats.nocs"></p>
            <p class="text-[11px] text-slate-400 mt-1">Izin &amp; scope kustom</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-indigo-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
          </div>
        </div>

        <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-rose-500/30 p-4 sm:p-5 flex items-center justify-between transition">
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Nonaktif / Expired</p>
            <p class="text-2xl sm:text-3xl font-bold text-rose-400 font-mono mt-1.5" x-text="userStats.inactive"></p>
            <p class="text-[11px] text-slate-400 mt-1">Dibekukan / kedaluwarsa</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-center text-rose-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
          </div>
        </div>
      </section>

      <!-- Sub-Tab Switcher: Daftar User vs Template Kredensial -->
      <div class="inline-flex p-1 rounded-xl bg-noc-card border border-noc-border gap-1">
        <button @click="userSubTab = 'users'"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold transition"
                :class="userSubTab === 'users' ? 'bg-amber-400 text-slate-950 shadow' : 'text-slate-400 hover:text-white hover:bg-noc-panel'">
          Daftar User
          <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono"
                :class="userSubTab === 'users' ? 'bg-slate-950/20 text-slate-950' : 'bg-slate-800 text-slate-300'"
                x-text="users.length"></span>
        </button>

        <button @click="userSubTab = 'templates'"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold transition"
                :class="userSubTab === 'templates' ? 'bg-sky-500 text-slate-950 shadow' : 'text-slate-400 hover:text-white hover:bg-noc-panel'">
          Template Kredensial
          <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono"
                :class="userSubTab === 'templates' ? 'bg-slate-950/20 text-slate-950' : 'bg-slate-800 text-slate-300'"
                x-text="templates.length"></span>
        </button>
      </div>

      <!-- =================================================================== -->
      <!-- SUB-TAB 1: DAFTAR USER                                              -->
      <!-- =================================================================== -->
      <section x-show="userSubTab === 'users'" class="rounded-2xl bg-noc-card border border-noc-border overflow-hidden shadow-xl">
        <div class="p-4 sm:px-5 sm:py-4 border-b border-noc-border space-y-3.5">
          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
              <h3 class="text-sm sm:text-base font-semibold text-white">Manajemen User &amp; Kredensial Akses</h3>
              <p class="text-xs text-slate-400">Kelola role, izin granular per aksi, ruang lingkup POP/Kategori, IP whitelist, masa berlaku, dan sesi aktif</p>
            </div>
            <span x-show="usersLoading" class="text-xs font-mono text-sky-400">Memuat data user...</span>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
            <div class="md:col-span-8 relative">
              <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
              </div>
              <input type="text" x-model="userSearchQuery"
                     placeholder="Cari nama, username, email, atau nama template..."
                     class="w-full pl-10 pr-4 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs sm:text-sm text-white placeholder-slate-500 focus:outline-none focus:border-sky-500 transition" />
            </div>

            <div class="md:col-span-4">
              <select x-model="userRoleFilter"
                      class="w-full px-3 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs sm:text-sm text-slate-200 focus:outline-none focus:border-sky-500 transition">
                <option value="ALL">Semua Role</option>
                <option value="admin">Admin (admin)</option>
                <option value="user">NOC (user)</option>
              </select>
            </div>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-noc-bg/70 border-b border-noc-border text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                <th class="py-3 pl-4 pr-3">User &amp; Kredensial</th>
                <th class="py-3 px-3">Role &amp; Template</th>
                <th class="py-3 px-3">Izin &amp; Ruang Lingkup</th>
                <th class="py-3 px-3">Status &amp; Masa Aktif</th>
                <th class="py-3 px-3">Sesi &amp; Login</th>
                <th class="py-3 pl-3 pr-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-noc-border/80 text-sm">
              <template x-for="u in filteredUsers" :key="u.id">
                <tr class="hover:bg-noc-panel/70 transition">
                  <td class="py-3 pl-4 pr-3">
                    <div class="flex items-center gap-2.5">
                      <div class="w-9 h-9 rounded-xl flex items-center justify-center font-mono text-xs font-bold border shrink-0"
                           :class="u.role === 'admin' ? 'bg-amber-500/15 text-amber-300 border-amber-500/30' : 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30'"
                           x-text="(u.name || 'U').slice(0, 2).toUpperCase()"></div>
                      <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                          <span class="font-semibold text-white text-xs sm:text-sm" x-text="u.name"></span>
                          <span x-show="u.id === authUser.id" class="px-1.5 py-0.5 rounded bg-sky-500/20 text-sky-300 text-[10px] font-mono">Anda</span>
                          <span x-show="u.must_change_password" title="Wajib ganti password saat login" class="px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-300 border border-amber-500/30 text-[10px]">Wajib Ganti PW</span>
                          <span x-show="u.allowed_ips && u.allowed_ips.length > 0" :title="'IP Whitelist: ' + u.allowed_ips.join(', ')" class="px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 text-[10px] font-mono">IP Lock</span>
                        </div>
                        <p class="text-[11px] text-slate-400 font-mono truncate">
                          @<span x-text="u.username"></span> • <span x-text="u.email"></span>
                        </p>
                      </div>
                    </div>
                  </td>

                  <td class="py-3 px-3 whitespace-nowrap">
                    <div class="space-y-1">
                      <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                            :class="u.role === 'admin' ? 'bg-amber-500/15 text-amber-300 border-amber-500/30' : 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30'">
                        <span x-text="u.role === 'admin' ? 'Admin (admin)' : 'NOC (user)'"></span>
                      </span>
                      <p x-show="u.permission_template_name" class="text-[11px] text-slate-400" x-text="u.permission_template_name"></p>
                    </div>
                  </td>

                  <td class="py-3 px-3">
                    <template x-if="u.role === 'admin'">
                      <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-amber-950/40 border border-amber-500/30 text-amber-200 text-[11px] font-medium">
                        Otoritas Penuh + Kelola User
                      </span>
                    </template>
                    <template x-if="u.role !== 'admin'">
                      <div class="space-y-1.5 max-w-xs">
                        <div class="flex items-center gap-1.5 flex-wrap">
                          <span class="px-2 py-0.5 rounded-md bg-sky-500/15 border border-sky-500/30 text-sky-300 text-[11px] font-mono font-semibold"
                                x-text="(u.permissions?.length || 0) + ' / ' + totalPermissionCount + ' izin'"></span>
                          <span class="px-2 py-0.5 rounded-md text-[11px] border"
                                :class="u.has_restricted_scope ? 'bg-purple-500/15 text-purple-300 border-purple-500/30' : 'bg-slate-800 text-slate-300 border-slate-700'"
                                x-text="formatScopeSummary(u.access_scopes)"></span>
                        </div>
                        <div class="flex flex-wrap gap-1">
                          <template x-for="perm in (u.permissions || []).slice(0, 4)" :key="perm">
                            <span class="px-1.5 py-0.5 rounded bg-slate-800/90 text-slate-300 text-[10px]"
                                  x-text="permissionShortLabel(perm)"></span>
                          </template>
                          <span x-show="(u.permissions?.length || 0) > 4"
                                class="px-1.5 py-0.5 rounded bg-slate-800/60 text-slate-400 text-[10px] font-mono"
                                x-text="'+' + (u.permissions.length - 4)"></span>
                        </div>
                      </div>
                    </template>
                  </td>

                  <td class="py-3 px-3 whitespace-nowrap">
                    <div class="space-y-1">
                      <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium border"
                            :class="!u.is_active ? 'bg-rose-500/15 text-rose-300 border-rose-500/30' : (u.is_expired ? 'bg-amber-500/15 text-amber-300 border-amber-500/30' : 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30')">
                        <span class="w-1.5 h-1.5 rounded-full"
                              :class="!u.is_active ? 'bg-rose-400' : (u.is_expired ? 'bg-amber-400' : 'bg-emerald-400')"></span>
                        <span x-text="!u.is_active ? 'Nonaktif' : (u.is_expired ? 'Kedaluwarsa' : 'Aktif')"></span>
                      </span>
                      <p x-show="u.expires_at" class="text-[10px] font-mono text-slate-400">
                        Exp: <span x-text="u.expires_at"></span>
                      </p>
                    </div>
                  </td>

                  <td class="py-3 px-3 whitespace-nowrap">
                    <div class="space-y-1">
                      <p class="font-mono text-xs text-slate-300" x-text="u.last_login_at || 'Belum pernah'"></p>
                      <span class="inline-flex items-center gap-1 text-[10px] font-mono"
                            :class="u.active_sessions_count > 0 ? 'text-emerald-400' : 'text-slate-500'">
                        <span class="w-1.5 h-1.5 rounded-full" :class="u.active_sessions_count > 0 ? 'bg-emerald-400' : 'bg-slate-600'"></span>
                        <span x-text="u.active_sessions_count + ' sesi aktif'"></span>
                      </span>
                    </div>
                  </td>

                  <td class="py-3 pl-3 pr-4 whitespace-nowrap text-right">
                    <div class="inline-flex items-center gap-1">
                      <button @click="openUserModal(u)" title="Edit User & Kredensial"
                              class="px-2.5 py-1 rounded-lg bg-sky-500/10 hover:bg-sky-500/20 text-sky-400 border border-sky-500/20 text-xs font-medium transition">
                        Edit
                      </button>
                      <button @click="revokeUserSessions(u)" :disabled="u.id === authUser.id || saving"
                              :title="u.id === authUser.id ? 'Gunakan Logout untuk sesi sendiri' : 'Force Logout (Putus Semua Sesi Aktif)'"
                              class="p-1.5 rounded-lg hover:bg-amber-500/20 text-slate-400 hover:text-amber-300 disabled:opacity-30 disabled:cursor-not-allowed transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                      </button>
                      <button @click="confirmDeleteUser(u)" :disabled="u.id === authUser.id"
                              :title="u.id === authUser.id ? 'Tidak dapat menghapus akun sendiri' : 'Hapus User'"
                              class="p-1.5 rounded-lg hover:bg-rose-500/20 text-slate-400 hover:text-rose-400 disabled:opacity-30 disabled:cursor-not-allowed transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                      </button>
                    </div>
                  </td>
                </tr>
              </template>

              <tr x-show="filteredUsers.length === 0 && !usersLoading" x-cloak>
                <td colspan="6" class="py-10 text-center text-xs text-slate-400">
                  Tidak ada user yang cocok dengan pencarian.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- =================================================================== -->
      <!-- SUB-TAB 2: TEMPLATE KREDENSIAL KUSTOM                               -->
      <!-- =================================================================== -->
      <section x-show="userSubTab === 'templates'" x-cloak class="space-y-4">
        <div class="rounded-2xl bg-noc-card border border-noc-border p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
          <div>
            <h3 class="text-sm sm:text-base font-semibold text-white">Template Kredensial &amp; Preset Hak Akses</h3>
            <p class="text-xs text-slate-400 mt-0.5">Buat template izin + scope reusable untuk mempercepat pembuatan akun NOC (tetap dapat di-override per akun)</p>
          </div>
          <span x-show="templatesLoading" class="text-xs font-mono text-sky-400">Memuat template...</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
          <template x-for="tpl in templates" :key="tpl.id">
            <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-sky-500/30 p-5 flex flex-col justify-between gap-4 transition shadow-lg">
              <div class="space-y-3">
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <div class="flex items-center gap-2">
                      <h4 class="text-sm font-bold text-white" x-text="tpl.name"></h4>
                      <span x-show="tpl.is_system" class="px-1.5 py-0.5 rounded bg-slate-800 border border-slate-700 text-[10px] font-mono text-slate-300">Sistem</span>
                    </div>
                    <p class="text-xs text-slate-400 mt-1 leading-relaxed" x-text="tpl.description || 'Tanpa deskripsi'"></p>
                  </div>
                  <span class="px-2 py-0.5 rounded-lg bg-sky-500/15 border border-sky-500/30 text-sky-300 text-[11px] font-mono shrink-0"
                        x-text="tpl.users_count + ' user'"></span>
                </div>

                <div class="flex items-center gap-2 text-[11px]">
                  <span class="px-2 py-0.5 rounded-md bg-noc-bg border border-noc-border text-slate-300 font-mono"
                        x-text="(tpl.permissions?.length || 0) + ' / ' + totalPermissionCount + ' izin'"></span>
                  <span class="px-2 py-0.5 rounded-md border"
                        :class="tpl.access_scopes ? 'bg-purple-500/15 text-purple-300 border-purple-500/30' : 'bg-noc-bg text-slate-400 border-noc-border'"
                        x-text="formatScopeSummary(tpl.access_scopes)"></span>
                </div>

                <div class="flex flex-wrap gap-1.5 pt-1">
                  <template x-for="perm in (tpl.permissions || [])" :key="perm">
                    <span class="px-2 py-0.5 rounded-md bg-slate-800/90 border border-slate-700/70 text-slate-200 text-[10px]"
                          x-text="permissionShortLabel(perm)"></span>
                  </template>
                </div>
              </div>

              <div class="flex items-center justify-end gap-2 pt-3 border-t border-noc-border/80">
                <button @click="openTemplateModal(tpl)"
                        class="px-3 py-1.5 rounded-lg bg-sky-500/10 hover:bg-sky-500/20 text-sky-300 border border-sky-500/25 text-xs font-medium transition">
                  Edit Template
                </button>
                <button x-show="!tpl.is_system" @click="confirmDeleteTemplate(tpl)"
                        class="px-3 py-1.5 rounded-lg bg-rose-950/40 hover:bg-rose-900/50 text-rose-300 border border-rose-500/30 text-xs font-medium transition">
                  Hapus
                </button>
              </div>
            </div>
          </template>
        </div>
      </section>

    </div>
