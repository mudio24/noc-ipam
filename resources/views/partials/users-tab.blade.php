    <!-- ===================================================================== -->
    <!-- TAB 3: KELOLA USER & KREDENSIAL (KHUSUS ADMIN)                        -->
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
            <p class="text-[11px] text-slate-400 mt-1">Operator izin kustom</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-indigo-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
          </div>
        </div>

        <div class="rounded-2xl bg-noc-card border border-noc-border hover:border-rose-500/30 p-4 sm:p-5 flex items-center justify-between transition">
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Nonaktif</p>
            <p class="text-2xl sm:text-3xl font-bold text-rose-400 font-mono mt-1.5" x-text="userStats.inactive"></p>
            <p class="text-[11px] text-slate-400 mt-1">Akun dibekukan sementara</p>
          </div>
          <div class="w-11 h-11 rounded-xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-center text-rose-400 shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
          </div>
        </div>
      </section>

      <!-- Tabel Daftar User + Filter Terintegrasi -->
      <section class="rounded-2xl bg-noc-card border border-noc-border overflow-hidden shadow-xl">
        <div class="p-4 sm:px-5 sm:py-4 border-b border-noc-border space-y-3.5">
          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
              <h3 class="text-sm sm:text-base font-semibold text-white">Manajemen User &amp; Kredensial Akses</h3>
              <p class="text-xs text-slate-400">Admin memiliki otoritas penuh; user NOC (<span class="font-mono text-slate-300">user</span>) dapat dikustomisasi izinnya per akun</p>
            </div>
            <span x-show="usersLoading" class="text-xs font-mono text-sky-400">Memuat data user...</span>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
            <div class="md:col-span-8 relative">
              <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
              </div>
              <input type="text" x-model="userSearchQuery"
                     placeholder="Cari nama, username, atau email user..."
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
                <th class="py-3 px-3">Role</th>
                <th class="py-3 px-3">Hak Akses Kustom</th>
                <th class="py-3 px-3">Status</th>
                <th class="py-3 px-3">Login Terakhir</th>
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
                        <div class="flex items-center gap-2">
                          <span class="font-semibold text-white text-xs sm:text-sm" x-text="u.name"></span>
                          <span x-show="u.id === authUser.id" class="px-1.5 py-0.5 rounded bg-sky-500/20 text-sky-300 text-[10px] font-mono">Anda</span>
                        </div>
                        <p class="text-[11px] text-slate-400 font-mono">
                          @<span x-text="u.username"></span> • <span x-text="u.email"></span>
                        </p>
                      </div>
                    </div>
                  </td>

                  <td class="py-3 px-3 whitespace-nowrap">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border"
                          :class="u.role === 'admin' ? 'bg-amber-500/15 text-amber-300 border-amber-500/30' : 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30'">
                      <span x-text="u.role === 'admin' ? 'Admin (admin)' : 'NOC (user)'"></span>
                    </span>
                  </td>

                  <td class="py-3 px-3">
                    <template x-if="u.role === 'admin'">
                      <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-amber-950/40 border border-amber-500/30 text-amber-200 text-[11px] font-medium">
                        Otoritas Penuh + Kelola User
                      </span>
                    </template>
                    <template x-if="u.role !== 'admin'">
                      <div class="flex flex-wrap gap-1.5 max-w-md">
                        <template x-for="perm in u.permissions" :key="perm">
                          <span class="px-2 py-0.5 rounded-md bg-slate-800 border border-slate-700 text-slate-200 text-[11px]"
                                x-text="permissionShortLabel(perm)"></span>
                        </template>
                        <span x-show="!u.permissions || u.permissions.length === 0"
                              class="px-2 py-0.5 rounded-md bg-slate-800/70 border border-slate-700 text-slate-400 text-[11px]">
                          Read-Only (Lihat IPAM)
                        </span>
                      </div>
                    </template>
                  </td>

                  <td class="py-3 px-3 whitespace-nowrap">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium border"
                          :class="u.is_active ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : 'bg-rose-500/15 text-rose-300 border-rose-500/30'">
                      <span class="w-1.5 h-1.5 rounded-full" :class="u.is_active ? 'bg-emerald-400' : 'bg-rose-400'"></span>
                      <span x-text="u.is_active ? 'Aktif' : 'Nonaktif'"></span>
                    </span>
                  </td>

                  <td class="py-3 px-3 whitespace-nowrap font-mono text-xs text-slate-400" x-text="u.last_login_at || 'Belum pernah'"></td>

                  <td class="py-3 pl-3 pr-4 whitespace-nowrap text-right">
                    <div class="inline-flex items-center gap-1">
                      <button @click="openUserModal(u)" title="Edit User & Hak Akses"
                              class="px-2.5 py-1.5 rounded-lg bg-sky-500/10 hover:bg-sky-500/20 text-sky-400 border border-sky-500/20 text-xs font-medium transition">
                        Edit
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

    </div>
