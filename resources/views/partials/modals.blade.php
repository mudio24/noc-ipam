  <!-- ===================================================================== -->
  <!-- DRAWER: DETAIL ALOKASI IP PER SUBNET                                  -->
  <!-- ===================================================================== -->
  <div x-show="drawerOpen" x-cloak class="fixed inset-0 z-40 overflow-hidden" aria-labelledby="drawer-title" role="dialog" aria-modal="true">
    <div x-show="drawerOpen"
         x-transition:enter="transition-opacity ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="closeDrawer()"
         class="fixed inset-0 bg-black/70 backdrop-blur-sm"></div>

    <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
      <div x-show="drawerOpen"
           x-transition:enter="transform transition ease-out duration-250"
           x-transition:enter-start="translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transform transition ease-in duration-200"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="translate-x-full"
           class="w-screen max-w-3xl bg-noc-card border-l border-noc-border shadow-2xl flex flex-col h-full">

        <template x-if="selectedSubnet">
          <div class="flex flex-col h-full">
            <!-- Drawer Header -->
            <div class="px-6 py-5 bg-noc-bg/90 border-b border-noc-border flex items-start justify-between gap-4">
              <div>
                <div class="flex flex-wrap items-center gap-2">
                  <span class="px-2.5 py-0.5 rounded-lg font-mono text-xs font-bold bg-sky-500/15 text-sky-300 border border-sky-500/30"
                        x-text="selectedSubnet.vlan"></span>
                  <h3 id="drawer-title" class="text-lg sm:text-xl font-bold font-mono text-white" x-text="selectedSubnet.cidr"></h3>
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border"
                        :class="categoryBadgeClass(selectedSubnet.category)"
                        x-text="selectedSubnet.category"></span>
                </div>
                <p class="text-xs sm:text-sm text-slate-300 mt-1.5">
                  <span class="font-semibold text-white" x-text="selectedSubnet.node"></span> — <span x-text="selectedSubnet.description"></span>
                </p>
              </div>
              <button @click="closeDrawer()" class="p-2 rounded-xl bg-noc-card hover:bg-slate-800 border border-noc-border text-slate-400 hover:text-white transition">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
              </button>
            </div>

            <!-- Drawer Body -->
            <div class="flex-1 overflow-y-auto p-6 space-y-6">

              <!-- Form Tambah / Edit Host IP -->
              <div x-show="(editingHostId && can('hosts.update')) || (!editingHostId && can('hosts.create'))"
                   class="rounded-2xl bg-noc-bg border border-noc-border p-4 space-y-3">
                <div class="flex items-center justify-between">
                  <h4 class="text-xs font-semibold uppercase tracking-wider text-sky-400"
                      x-text="editingHostId ? 'Edit Alokasi IP Host' : '+ Tambah Alokasi IP Host Baru'"></h4>
                  <button x-show="editingHostId" @click="resetHostForm()" class="text-xs text-slate-400 hover:text-white">
                    Batal Edit
                  </button>
                </div>

                <form @submit.prevent="saveHost()" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                  <div class="sm:col-span-4">
                    <label class="block text-[11px] font-medium text-slate-400 mb-1">Alamat IP / Range *</label>
                    <input type="text" x-model="hostForm.ip" required placeholder="mis. 10.10.2.8"
                           class="w-full px-3 py-2 rounded-xl bg-noc-card border border-noc-border font-mono text-xs text-white focus:outline-none focus:border-sky-500" />
                  </div>
                  <div class="sm:col-span-5">
                    <label class="block text-[11px] font-medium text-slate-400 mb-1">Nama Perangkat / Router *</label>
                    <input type="text" x-model="hostForm.device" required placeholder="mis. OLT ZTE C320"
                           class="w-full px-3 py-2 rounded-xl bg-noc-card border border-noc-border text-xs text-white focus:outline-none focus:border-sky-500" />
                  </div>
                  <div class="sm:col-span-3">
                    <label class="block text-[11px] font-medium text-slate-400 mb-1">Status</label>
                    <select x-model="hostForm.status"
                            class="w-full px-3 py-2 rounded-xl bg-noc-card border border-noc-border text-xs text-white focus:outline-none focus:border-sky-500">
                      <option value="Active">Active</option>
                      <option value="Reserved">Reserved</option>
                      <option value="Free">Free</option>
                    </select>
                  </div>
                  <div class="sm:col-span-4">
                    <label class="block text-[11px] font-medium text-slate-400 mb-1">Interface / Port</label>
                    <input type="text" x-model="hostForm.iface" placeholder="mis. vlan99 (sfp1)"
                           class="w-full px-3 py-2 rounded-xl bg-noc-card border border-noc-border font-mono text-xs text-white focus:outline-none focus:border-sky-500" />
                  </div>
                  <div class="sm:col-span-6">
                    <label class="block text-[11px] font-medium text-slate-400 mb-1">Catatan Shift NOC</label>
                    <input type="text" x-model="hostForm.note" placeholder="Fungsi link, peer, atau catatan teknis"
                           class="w-full px-3 py-2 rounded-xl bg-noc-card border border-noc-border text-xs text-white focus:outline-none focus:border-sky-500" />
                  </div>
                  <div class="sm:col-span-2 flex items-end">
                    <button type="submit" :disabled="saving"
                            class="w-full py-2 px-3 rounded-xl bg-sky-500 hover:bg-sky-400 disabled:opacity-50 text-slate-950 font-semibold text-xs transition">
                      <span x-text="editingHostId ? 'Update' : 'Simpan'"></span>
                    </button>
                  </div>
                </form>
              </div>

              <!-- Read-only info banner -->
              <div x-show="!can('hosts.view')" class="rounded-xl bg-amber-950/30 border border-amber-500/30 px-4 py-3 text-xs text-amber-200">
                Akun Anda tidak memiliki izin <span class="font-mono">hosts.view</span> untuk melihat daftar IP host.
              </div>

              <div x-show="can('hosts.view') && !can('hosts.create') && !can('hosts.update') && !can('hosts.delete') && !can('hosts.cycle_status')"
                   class="rounded-xl bg-noc-bg border border-noc-border px-4 py-3 text-xs text-slate-400">
                Mode <span class="text-slate-200 font-medium">Read-Only</span>: Anda dapat melihat dan menyalin IP host, tetapi tidak memiliki izin mengubah data host.
              </div>

              <!-- Filter Status -->
              <div x-show="can('hosts.view')" class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-1.5">
                  <button @click="drawerStatusFilter = 'ALL'"
                          class="px-3 py-1 rounded-lg text-xs font-medium transition"
                          :class="drawerStatusFilter === 'ALL' ? 'bg-sky-500/20 text-sky-300 border border-sky-500/30' : 'bg-noc-bg text-slate-400 hover:text-white'">
                    Semua (<span x-text="selectedSubnet.hosts.length"></span>)
                  </button>
                  <button @click="drawerStatusFilter = 'Active'"
                          class="px-3 py-1 rounded-lg text-xs font-medium transition"
                          :class="drawerStatusFilter === 'Active' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-noc-bg text-slate-400 hover:text-white'">
                    Active (<span x-text="selectedSubnet.hosts.filter(h => h.status === 'Active').length"></span>)
                  </button>
                  <button @click="drawerStatusFilter = 'Reserved'"
                          class="px-3 py-1 rounded-lg text-xs font-medium transition"
                          :class="drawerStatusFilter === 'Reserved' ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'bg-noc-bg text-slate-400 hover:text-white'">
                    Reserved (<span x-text="selectedSubnet.hosts.filter(h => h.status === 'Reserved').length"></span>)
                  </button>
                  <button @click="drawerStatusFilter = 'Free'"
                          class="px-3 py-1 rounded-lg text-xs font-medium transition"
                          :class="drawerStatusFilter === 'Free' ? 'bg-slate-700 text-slate-200 border border-slate-600' : 'bg-noc-bg text-slate-400 hover:text-white'">
                    Free (<span x-text="selectedSubnet.hosts.filter(h => h.status === 'Free').length"></span>)
                  </button>
                </div>
                <span x-show="can('hosts.cycle_status')" class="text-[11px] text-slate-400">Klik badge status untuk rotasi cepat</span>
              </div>

              <!-- Tabel Alokasi IP Host -->
              <div x-show="can('hosts.view')" class="rounded-2xl border border-noc-border overflow-hidden">
                <div class="overflow-x-auto">
                  <table class="w-full text-left border-collapse">
                    <thead>
                      <tr class="bg-noc-bg/80 border-b border-noc-border text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <th class="py-3 px-3.5">Alamat IP</th>
                        <th class="py-3 px-3.5">Perangkat &amp; Interface</th>
                        <th class="py-3 px-3.5">Status</th>
                        <th class="py-3 px-3.5">Catatan NOC</th>
                        <th x-show="can('hosts.update') || can('hosts.delete')" class="py-3 px-3.5 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-noc-border text-xs">
                      <template x-for="host in filteredDrawerHosts" :key="host.id">
                        <tr class="hover:bg-noc-panel/60 transition">
                          <td class="py-3 px-3.5 whitespace-nowrap">
                            <div class="flex items-center gap-1.5">
                              <span class="font-mono font-semibold text-sky-300 text-xs sm:text-sm" x-text="host.ip"></span>
                              <button @click="copyToClipboard(host.ip)" title="Salin IP"
                                      class="p-1 rounded hover:bg-slate-700 text-slate-400 hover:text-white transition">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                              </button>
                            </div>
                          </td>

                          <td class="py-3 px-3.5">
                            <p class="font-semibold text-white" x-text="host.device"></p>
                            <p class="font-mono text-[11px] text-slate-400 mt-0.5" x-text="host.iface || '-'"></p>
                          </td>

                          <td class="py-3 px-3.5 whitespace-nowrap">
                            <button @click="can('hosts.cycle_status') && cycleHostStatus(host)"
                                    :disabled="!can('hosts.cycle_status')"
                                    :title="can('hosts.cycle_status') ? 'Klik untuk ganti status' : host.status"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border transition disabled:cursor-default"
                                    :class="statusBadgeClass(host.status)">
                              <span class="w-1.5 h-1.5 rounded-full"
                                    :class="{
                                      'bg-emerald-400': host.status === 'Active',
                                      'bg-amber-400': host.status === 'Reserved',
                                      'bg-slate-400': host.status === 'Free'
                                    }"></span>
                              <span x-text="host.status"></span>
                            </button>
                          </td>

                          <td class="py-3 px-3.5 text-slate-300 max-w-[220px]">
                            <span x-text="host.note || '-'"></span>
                          </td>

                          <td x-show="can('hosts.update') || can('hosts.delete')" class="py-3 px-3.5 whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-1">
                              <button x-show="can('hosts.update')" @click="editHost(host)" title="Edit Host"
                                      class="p-1.5 rounded-lg hover:bg-slate-700 text-slate-400 hover:text-white transition">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                              </button>
                              <button x-show="can('hosts.delete')" @click="deleteHost(host.id)" title="Hapus Host"
                                      class="p-1.5 rounded-lg hover:bg-rose-500/20 text-slate-400 hover:text-rose-400 transition">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                              </button>
                            </div>
                          </td>
                        </tr>
                      </template>

                      <tr x-show="filteredDrawerHosts.length === 0">
                        <td :colspan="(can('hosts.update') || can('hosts.delete')) ? 5 : 4" class="py-8 text-center text-xs text-slate-400">
                          Belum ada data host IP pada filter status ini.
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

            </div>
          </div>
        </template>
      </div>
    </div>
  </div>

  <!-- ===================================================================== -->
  <!-- MODAL: TAMBAH / EDIT SUBNET & VLAN                                    -->
  <!-- ===================================================================== -->
  <div x-show="subnetModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div @click="subnetModalOpen = false" class="fixed inset-0 bg-black/75 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-lg rounded-2xl bg-noc-card border border-noc-border shadow-2xl p-6 space-y-5 z-10">
      <div class="flex items-center justify-between border-b border-noc-border pb-3">
        <h3 class="text-base font-bold text-white" x-text="editingSubnetId ? 'Edit Subnet / VLAN' : 'Tambah Subnet / VLAN Baru'"></h3>
        <button @click="subnetModalOpen = false" class="text-slate-400 hover:text-white p-1 rounded-lg">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <form @submit.prevent="saveSubnet()" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">VLAN ID / Label *</label>
            <input type="text" x-model="subnetForm.vlan" required placeholder="mis. VLAN 115"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-noc-bg border border-noc-border font-mono text-sm text-white focus:outline-none focus:border-sky-500" />
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Subnet / CIDR *</label>
            <input type="text" x-model="subnetForm.cidr" required placeholder="mis. 172.24.26.0/30"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-noc-bg border border-noc-border font-mono text-sm text-white focus:outline-none focus:border-sky-500" />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Kategori Segmen *</label>
            <select x-model="subnetForm.category"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-sky-500">
              <option value="Management">Management</option>
              <option value="PTP Transport">PTP Transport</option>
              <option value="PPPoE">PPPoE</option>
              <option value="Local/Lab">Local/Lab</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Node / POP Terkait *</label>
            <input type="text" x-model="subnetForm.node" required placeholder="mis. POP Baru / RO DIST"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-sky-500" />
          </div>
        </div>

        <div>
          <label class="block text-xs font-medium text-slate-300 mb-1">Keterangan Segmen</label>
          <textarea rows="2" x-model="subnetForm.description" placeholder="Deskripsi fungsi VLAN atau link antar router"
                    class="w-full px-3.5 py-2 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-sky-500"></textarea>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2">
          <button type="button" @click="subnetModalOpen = false"
                  class="px-4 py-2 rounded-xl bg-noc-bg hover:bg-slate-800 border border-noc-border text-xs font-medium text-slate-300 transition">
            Batal
          </button>
          <button type="submit" :disabled="saving"
                  class="px-4 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 disabled:opacity-50 text-slate-950 font-semibold text-xs transition">
            Simpan Subnet
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ===================================================================== -->
  <!-- MODAL: TAMBAH / EDIT USER & KREDENSIAL KUSTOM (3 TAB, ADMIN ONLY)     -->
  <!-- ===================================================================== -->
  <div x-show="userModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div @click="userModalOpen = false" class="fixed inset-0 bg-black/75 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-2xl max-h-[92vh] flex flex-col rounded-2xl bg-noc-card border border-noc-border shadow-2xl z-10 overflow-hidden">

      <!-- Modal Header -->
      <div class="px-6 py-4 bg-noc-bg/90 border-b border-noc-border flex items-center justify-between shrink-0">
        <div>
          <h3 class="text-base font-bold text-white" x-text="editingUserId ? 'Edit User & Kredensial Kustom' : 'Tambah User Baru'"></h3>
          <p class="text-xs text-slate-400 mt-0.5">Konfigurasi identitas, matriks izin granular, ruang lingkup POP/VLAN &amp; keamanan login</p>
        </div>
        <button @click="userModalOpen = false" class="text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <!-- Modal Tab Switcher -->
      <div class="px-6 pt-3 pb-0 bg-noc-bg/50 border-b border-noc-border flex items-center gap-1 shrink-0">
        <button type="button" @click="userModalTab = 'account'"
                class="px-3.5 py-2 text-xs font-semibold rounded-t-xl border-b-2 transition"
                :class="userModalTab === 'account' ? 'border-sky-400 text-sky-300 bg-noc-card' : 'border-transparent text-slate-400 hover:text-white'">
          1. Akun &amp; Keamanan
        </button>
        <button type="button" x-show="userForm.role === 'user'" @click="userModalTab = 'permissions'"
                class="px-3.5 py-2 text-xs font-semibold rounded-t-xl border-b-2 transition flex items-center gap-1.5"
                :class="userModalTab === 'permissions' ? 'border-sky-400 text-sky-300 bg-noc-card' : 'border-transparent text-slate-400 hover:text-white'">
          2. Matriks Hak Akses
          <span class="px-1.5 py-0.5 rounded bg-slate-800 text-[10px] font-mono text-sky-300" x-text="userForm.permissions.length"></span>
        </button>
        <button type="button" x-show="userForm.role === 'user'" @click="userModalTab = 'scope'"
                class="px-3.5 py-2 text-xs font-semibold rounded-t-xl border-b-2 transition flex items-center gap-1.5"
                :class="userModalTab === 'scope' ? 'border-purple-400 text-purple-300 bg-noc-card' : 'border-transparent text-slate-400 hover:text-white'">
          3. Ruang Lingkup (Scope)
          <span class="px-1.5 py-0.5 rounded text-[10px] font-mono"
                :class="userForm.scope_mode === 'restricted' ? 'bg-purple-500/20 text-purple-300' : 'bg-slate-800 text-slate-400'"
                x-text="userForm.scope_mode === 'restricted' ? 'Terbatas' : 'Semua'"></span>
        </button>
      </div>

      <!-- Modal Form Body -->
      <form @submit.prevent="saveUser()" class="flex-1 flex flex-col overflow-hidden">
        <div class="flex-1 overflow-y-auto p-6 space-y-4">
          <div x-show="userFormError" x-cloak class="p-3 rounded-xl bg-rose-950/50 border border-rose-500/40 text-xs text-rose-200" x-text="userFormError"></div>

          <!-- TAB 1: AKUN & KEAMANAN -->
          <div x-show="userModalTab === 'account'" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Nama Lengkap *</label>
                <input type="text" x-model="userForm.name" required placeholder="mis. Budi (NOC Shift 1)"
                       class="w-full px-3.5 py-2 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-sky-500" />
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Username *</label>
                <input type="text" x-model="userForm.username" required placeholder="mis. noc_budi"
                       class="w-full px-3.5 py-2 rounded-xl bg-noc-bg border border-noc-border font-mono text-sm text-white focus:outline-none focus:border-sky-500" />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Email *</label>
                <input type="email" x-model="userForm.email" required placeholder="noc_budi@noc-ipam.local"
                       class="w-full px-3.5 py-2 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-sky-500" />
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Role *</label>
                <select x-model="userForm.role"
                        class="w-full px-3.5 py-2 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-sky-500">
                  <option value="user">NOC (user)</option>
                  <option value="admin">Admin (admin)</option>
                </select>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">
                  <span x-text="editingUserId ? 'Password Baru (opsional)' : 'Password *'"></span>
                </label>
                <input type="password" x-model="userForm.password" :required="!editingUserId" minlength="6"
                       placeholder="Minimal 6 karakter"
                       class="w-full px-3.5 py-2 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-sky-500" />
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">
                  <span x-text="editingUserId ? 'Konfirmasi Password Baru' : 'Konfirmasi Password *'"></span>
                </label>
                <input type="password" x-model="userForm.password_confirmation" :required="!editingUserId || userForm.password.length > 0"
                       placeholder="Ulangi password"
                       class="w-full px-3.5 py-2 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-sky-500" />
              </div>
            </div>

            <!-- Security Toggles -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <label class="flex items-center justify-between rounded-xl bg-noc-bg border border-noc-border px-3.5 py-3 cursor-pointer">
                <div>
                  <p class="text-xs font-semibold text-white">Status Akun Aktif</p>
                  <p class="text-[11px] text-slate-400">Izinkan akun ini untuk login</p>
                </div>
                <input type="checkbox" x-model="userForm.is_active"
                       class="w-4 h-4 rounded border-noc-border bg-noc-card text-sky-500 focus:ring-sky-500/30" />
              </label>

              <label class="flex items-center justify-between rounded-xl bg-noc-bg border border-noc-border px-3.5 py-3 cursor-pointer">
                <div>
                  <p class="text-xs font-semibold text-white">Wajib Ganti Password</p>
                  <p class="text-[11px] text-slate-400">Paksa ubah saat login berikutnya</p>
                </div>
                <input type="checkbox" x-model="userForm.must_change_password"
                       class="w-4 h-4 rounded border-noc-border bg-noc-card text-amber-400 focus:ring-amber-400/30" />
              </label>
            </div>

            <!-- Extra Credential Policies for NOC -->
            <div x-show="userForm.role === 'user'" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
              <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Masa Berlaku Akun (Opsional)</label>
                <input type="datetime-local" x-model="userForm.expires_at"
                       class="w-full px-3 py-2 rounded-xl bg-noc-bg border border-noc-border font-mono text-xs text-white focus:outline-none focus:border-sky-500" />
                <p class="text-[11px] text-slate-500 mt-1">Kosongkan untuk akun permanen (tanpa batas waktu)</p>
              </div>

              <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Whitelist IP / CIDR Login (Opsional)</label>
                <textarea rows="2" x-model="userForm.allowed_ips_text"
                          placeholder="192.168.22.0/24&#10;127.0.0.1"
                          class="w-full px-3 py-2 rounded-xl bg-noc-bg border border-noc-border font-mono text-xs text-white focus:outline-none focus:border-sky-500"></textarea>
                <p class="text-[11px] text-slate-500 mt-1">1 IP/CIDR per baris. Kosongkan jika bebas dari IP mana saja.</p>
              </div>
            </div>

            <div x-show="userForm.role === 'admin'" class="rounded-xl bg-amber-950/30 border border-amber-500/30 p-3.5 text-xs text-amber-200">
              Role <span class="font-mono font-semibold">Admin (admin)</span> otomatis memiliki seluruh izin IPAM, Calculator, Reset Topologi, dan Kelola User tanpa batasan scope/IP.
            </div>
          </div>

          <!-- TAB 2: MATRIKS HAK AKSES -->
          <div x-show="userModalTab === 'permissions' && userForm.role === 'user'" class="space-y-4">
            <!-- Template Picker -->
            <div class="rounded-xl bg-noc-bg border border-noc-border p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div class="flex-1">
                <label class="block text-xs font-semibold text-sky-400 mb-1">Terapkan dari Template Kredensial</label>
                <select x-model="userForm.permission_template_id"
                        @change="applyTemplateToUserForm($event.target.value)"
                        class="w-full px-3 py-2 rounded-xl bg-noc-card border border-noc-border text-xs text-white focus:outline-none focus:border-sky-500">
                  <option value="">-- Kustom Manual (Tanpa Template) --</option>
                  <template x-for="tpl in templates" :key="tpl.id">
                    <option :value="String(tpl.id)" x-text="tpl.name + ' (' + (tpl.permissions?.length || 0) + ' izin)'"></option>
                  </template>
                </select>
              </div>
              <div class="flex items-center gap-1.5 sm:pt-5">
                <button type="button" @click="selectAllPermissions(userForm, true)"
                        class="px-2.5 py-1.5 rounded-lg bg-noc-card hover:bg-slate-800 border border-noc-border text-[11px] text-emerald-300">
                  Pilih Semua
                </button>
                <button type="button" @click="selectAllPermissions(userForm, false)"
                        class="px-2.5 py-1.5 rounded-lg bg-noc-card hover:bg-slate-800 border border-noc-border text-[11px] text-slate-300">
                  Kosongkan
                </button>
              </div>
            </div>

            <!-- Permission Groups Matrix -->
            <div class="space-y-3">
              <template x-for="group in permissionGroups" :key="group.key">
                <div class="rounded-2xl bg-noc-bg border border-noc-border p-4 space-y-2.5">
                  <div class="flex items-center justify-between border-b border-noc-border/70 pb-2">
                    <div>
                      <p class="text-xs font-bold text-white" x-text="group.label"></p>
                      <p class="text-[11px] text-slate-400" x-text="group.description"></p>
                    </div>
                    <button type="button" @click="togglePermissionGroup(userForm, group)"
                            class="px-2.5 py-1 rounded-lg bg-noc-card hover:bg-slate-800 border border-noc-border text-[11px] font-medium text-sky-300 transition"
                            x-text="isGroupFullySelected(userForm, group) ? 'Lepas Semua' : 'Pilih Semua'"></button>
                  </div>

                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <template x-for="perm in group.permissions" :key="perm.key">
                      <label class="flex items-start gap-2.5 p-2.5 rounded-xl bg-noc-card/80 hover:bg-noc-panel border border-noc-border cursor-pointer transition">
                        <input type="checkbox" :value="perm.key" x-model="userForm.permissions"
                               class="mt-0.5 w-4 h-4 rounded border-noc-border bg-noc-bg text-sky-500 focus:ring-sky-500/30" />
                        <div class="min-w-0">
                          <p class="text-xs text-slate-200 leading-snug" x-text="perm.label"></p>
                          <p class="text-[10px] font-mono text-slate-500" x-text="perm.key"></p>
                        </div>
                      </label>
                    </template>
                  </div>
                </div>
              </template>
            </div>
          </div>

          <!-- TAB 3: RUANG LINGKUP (SCOPE ACCESS) -->
          <div x-show="userModalTab === 'scope' && userForm.role === 'user'" class="space-y-4">
            <div class="grid grid-cols-2 gap-3">
              <button type="button" @click="userForm.scope_mode = 'all'"
                      class="p-3.5 rounded-xl border text-left transition"
                      :class="userForm.scope_mode === 'all' ? 'bg-sky-500/15 border-sky-500/40 text-white' : 'bg-noc-bg border-noc-border text-slate-400 hover:text-white'">
                <p class="text-xs font-bold">Semua Segmen</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Akses seluruh VLAN, POP, &amp; kategori sesuai izin</p>
              </button>
              <button type="button" @click="userForm.scope_mode = 'restricted'"
                      class="p-3.5 rounded-xl border text-left transition"
                      :class="userForm.scope_mode === 'restricted' ? 'bg-purple-500/15 border-purple-500/40 text-white' : 'bg-noc-bg border-noc-border text-slate-400 hover:text-white'">
                <p class="text-xs font-bold">Batasi Ruang Lingkup</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Hanya kategori, Node/POP, atau VLAN tertentu</p>
              </button>
            </div>

            <div x-show="userForm.scope_mode === 'restricted'" class="space-y-4">
              <p class="text-xs text-slate-400 bg-noc-bg border border-noc-border rounded-xl px-3.5 py-2.5">
                User dapat mengakses subnet yang cocok dengan <span class="text-white font-semibold">salah satu</span> kriteria di bawah (Kategori, Node/POP, atau Subnet spesifik).
              </p>

              <!-- Categories -->
              <div class="rounded-xl bg-noc-bg border border-noc-border p-3.5 space-y-2">
                <p class="text-xs font-semibold text-slate-200">Kategori Segmen</p>
                <div class="flex flex-wrap gap-2">
                  <template x-for="cat in (scopeOptions?.categories || [])" :key="cat">
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-noc-card border border-noc-border text-xs text-slate-200 cursor-pointer hover:border-sky-500/40">
                      <input type="checkbox" :value="cat" x-model="userForm.access_scopes.categories"
                             class="w-3.5 h-3.5 rounded border-noc-border bg-noc-bg text-purple-500" />
                      <span x-text="cat"></span>
                    </label>
                  </template>
                </div>
              </div>

              <!-- Nodes / POP -->
              <div class="rounded-xl bg-noc-bg border border-noc-border p-3.5 space-y-2">
                <p class="text-xs font-semibold text-slate-200">Node / POP Terkait</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-36 overflow-y-auto pr-1">
                  <template x-for="node in (scopeOptions?.nodes || [])" :key="node">
                    <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-noc-card border border-noc-border text-xs text-slate-200 cursor-pointer hover:border-sky-500/40">
                      <input type="checkbox" :value="node" x-model="userForm.access_scopes.nodes"
                             class="w-3.5 h-3.5 rounded border-noc-border bg-noc-bg text-purple-500 shrink-0" />
                      <span class="truncate" x-text="node"></span>
                    </label>
                  </template>
                </div>
              </div>

              <!-- Specific Subnets -->
              <div class="rounded-xl bg-noc-bg border border-noc-border p-3.5 space-y-2">
                <p class="text-xs font-semibold text-slate-200">Subnet / VLAN Spesifik</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-40 overflow-y-auto pr-1">
                  <template x-for="sub in (scopeOptions?.subnets || [])" :key="sub.id">
                    <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-noc-card border border-noc-border text-xs text-slate-200 cursor-pointer hover:border-sky-500/40">
                      <input type="checkbox" :value="sub.id" x-model.number="userForm.access_scopes.subnet_ids"
                             class="w-3.5 h-3.5 rounded border-noc-border bg-noc-bg text-purple-500 shrink-0" />
                      <span class="font-mono text-sky-300 shrink-0" x-text="sub.vlan"></span>
                      <span class="font-mono text-[11px] text-slate-400 truncate" x-text="sub.cidr"></span>
                    </label>
                  </template>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-6 py-4 bg-noc-bg/90 border-t border-noc-border flex items-center justify-between gap-2 shrink-0">
          <div class="text-[11px] text-slate-400">
            <span x-show="userForm.role === 'user'" x-text="userForm.permissions.length + ' izin dipilih • ' + (userForm.scope_mode === 'restricted' ? 'Scope Terbatas' : 'Semua Segmen')"></span>
            <span x-show="userForm.role === 'admin'" class="text-amber-300">Otoritas Penuh Admin</span>
          </div>
          <div class="flex items-center gap-2">
            <button type="button" @click="userModalOpen = false"
                    class="px-4 py-2 rounded-xl bg-noc-card hover:bg-slate-800 border border-noc-border text-xs font-medium text-slate-300 transition">
              Batal
            </button>
            <button type="submit" :disabled="saving"
                    class="px-4 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 disabled:opacity-50 text-slate-950 font-semibold text-xs transition">
              <span x-text="editingUserId ? 'Update User' : 'Simpan User'"></span>
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- ===================================================================== -->
  <!-- MODAL: TAMBAH / EDIT TEMPLATE KREDENSIAL (ADMIN ONLY)                 -->
  <!-- ===================================================================== -->
  <div x-show="templateModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div @click="templateModalOpen = false" class="fixed inset-0 bg-black/75 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-2xl max-h-[90vh] flex flex-col rounded-2xl bg-noc-card border border-noc-border shadow-2xl z-10 overflow-hidden">
      <div class="px-6 py-4 bg-noc-bg/90 border-b border-noc-border flex items-center justify-between shrink-0">
        <div>
          <h3 class="text-base font-bold text-white" x-text="editingTemplateId ? 'Edit Template Kredensial' : 'Tambah Template Kredensial Baru'"></h3>
          <p class="text-xs text-slate-400 mt-0.5">Simpan kombinasi hak akses &amp; default scope agar mudah digunakan ulang</p>
        </div>
        <button @click="templateModalOpen = false" class="text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <form @submit.prevent="saveTemplate()" class="flex-1 flex flex-col overflow-hidden">
        <div class="flex-1 overflow-y-auto p-6 space-y-4">
          <div x-show="templateFormError" x-cloak class="p-3 rounded-xl bg-rose-950/50 border border-rose-500/40 text-xs text-rose-200" x-text="templateFormError"></div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-medium text-slate-300 mb-1">Nama Template *</label>
              <input type="text" x-model="templateForm.name" required placeholder="mis. Teknisi POP Caswan"
                     class="w-full px-3.5 py-2 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-sky-500" />
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-300 mb-1">Deskripsi Singkat</label>
              <input type="text" x-model="templateForm.description" placeholder="Fungsi atau target operator"
                     class="w-full px-3.5 py-2 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-sky-500" />
            </div>
          </div>

          <!-- Permissions Matrix -->
          <div class="space-y-3">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold uppercase tracking-wider text-sky-400">Matriks Hak Akses Template</p>
              <div class="flex gap-1.5">
                <button type="button" @click="selectAllPermissions(templateForm, true)"
                        class="px-2 py-1 rounded-lg bg-noc-bg border border-noc-border text-[11px] text-emerald-300">Pilih Semua</button>
                <button type="button" @click="selectAllPermissions(templateForm, false)"
                        class="px-2 py-1 rounded-lg bg-noc-bg border border-noc-border text-[11px] text-slate-300">Kosongkan</button>
              </div>
            </div>

            <template x-for="group in permissionGroups" :key="group.key">
              <div class="rounded-xl bg-noc-bg border border-noc-border p-3.5 space-y-2">
                <div class="flex items-center justify-between">
                  <p class="text-xs font-bold text-white" x-text="group.label"></p>
                  <button type="button" @click="togglePermissionGroup(templateForm, group)"
                          class="text-[11px] text-sky-300 hover:underline"
                          x-text="isGroupFullySelected(templateForm, group) ? 'Lepas Semua' : 'Pilih Semua'"></button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                  <template x-for="perm in group.permissions" :key="perm.key">
                    <label class="flex items-center gap-2 p-2 rounded-lg bg-noc-card border border-noc-border text-xs text-slate-200 cursor-pointer">
                      <input type="checkbox" :value="perm.key" x-model="templateForm.permissions"
                             class="w-3.5 h-3.5 rounded border-noc-border bg-noc-bg text-sky-500" />
                      <span x-text="perm.label"></span>
                    </label>
                  </template>
                </div>
              </div>
            </template>
          </div>

          <!-- Default Scope for Template -->
          <div class="rounded-xl bg-noc-bg border border-noc-border p-3.5 space-y-3">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold text-white">Default Ruang Lingkup (Scope)</p>
              <div class="inline-flex rounded-lg bg-noc-card border border-noc-border p-0.5 text-[11px]">
                <button type="button" @click="templateForm.scope_mode = 'all'"
                        class="px-2.5 py-1 rounded-md transition"
                        :class="templateForm.scope_mode === 'all' ? 'bg-sky-500 text-slate-950 font-semibold' : 'text-slate-400'">Semua</button>
                <button type="button" @click="templateForm.scope_mode = 'restricted'"
                        class="px-2.5 py-1 rounded-md transition"
                        :class="templateForm.scope_mode === 'restricted' ? 'bg-purple-500 text-white font-semibold' : 'text-slate-400'">Terbatas</button>
              </div>
            </div>

            <div x-show="templateForm.scope_mode === 'restricted'" class="space-y-2.5">
              <div class="flex flex-wrap gap-1.5">
                <template x-for="cat in (scopeOptions?.categories || [])" :key="cat">
                  <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-noc-card border border-noc-border text-xs text-slate-200 cursor-pointer">
                    <input type="checkbox" :value="cat" x-model="templateForm.access_scopes.categories"
                           class="w-3.5 h-3.5 rounded border-noc-border bg-noc-bg text-purple-500" />
                    <span x-text="cat"></span>
                  </label>
                </template>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-28 overflow-y-auto">
                <template x-for="node in (scopeOptions?.nodes || [])" :key="node">
                  <label class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-noc-card border border-noc-border text-xs text-slate-200 cursor-pointer">
                    <input type="checkbox" :value="node" x-model="templateForm.access_scopes.nodes"
                           class="w-3.5 h-3.5 rounded border-noc-border bg-noc-bg text-purple-500 shrink-0" />
                    <span class="truncate" x-text="node"></span>
                  </label>
                </template>
              </div>
            </div>
          </div>
        </div>

        <div class="px-6 py-4 bg-noc-bg/90 border-t border-noc-border flex items-center justify-end gap-2 shrink-0">
          <button type="button" @click="templateModalOpen = false"
                  class="px-4 py-2 rounded-xl bg-noc-card border border-noc-border text-xs font-medium text-slate-300">Batal</button>
          <button type="submit" :disabled="saving"
                  class="px-4 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 disabled:opacity-50 text-slate-950 font-semibold text-xs">
            <span x-text="editingTemplateId ? 'Update Template' : 'Simpan Template'"></span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ===================================================================== -->
  <!-- MODAL: UBAH PASSWORD SENDIRI (SUPPORT WAJIB GANTI PASSWORD)           -->
  <!-- ===================================================================== -->
  <div x-show="passwordModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div @click="closePasswordModal()" class="fixed inset-0 bg-black/75 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-md rounded-2xl bg-noc-card border border-noc-border shadow-2xl p-6 space-y-4 z-10">
      <div class="flex items-center justify-between border-b border-noc-border pb-3">
        <h3 class="text-base font-bold text-white" x-text="authUser.must_change_password ? 'Wajib Ganti Password' : 'Ubah Password Akun'"></h3>
        <button x-show="!authUser.must_change_password" @click="closePasswordModal()" class="text-slate-400 hover:text-white p-1 rounded-lg">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <div x-show="authUser.must_change_password" class="p-3 rounded-xl bg-amber-950/40 border border-amber-500/40 text-xs text-amber-200">
        Administrator mewajibkan Anda mengganti password terlebih dahulu sebelum melanjutkan penggunaan dashboard.
      </div>

      <div x-show="passwordFormError" x-cloak class="p-3 rounded-xl bg-rose-950/50 border border-rose-500/40 text-xs text-rose-200" x-text="passwordFormError"></div>

      <form @submit.prevent="saveOwnPassword()" class="space-y-4">
        <div>
          <label class="block text-xs font-medium text-slate-300 mb-1">Password Saat Ini *</label>
          <input type="password" x-model="passwordForm.current_password" required
                 class="w-full px-3.5 py-2.5 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-sky-500" />
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-300 mb-1">Password Baru *</label>
          <input type="password" x-model="passwordForm.password" required minlength="6"
                 class="w-full px-3.5 py-2.5 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-sky-500" />
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-300 mb-1">Konfirmasi Password Baru *</label>
          <input type="password" x-model="passwordForm.password_confirmation" required
                 class="w-full px-3.5 py-2.5 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-sky-500" />
        </div>
        <div class="flex items-center justify-end gap-2 pt-2">
          <button x-show="!authUser.must_change_password" type="button" @click="closePasswordModal()"
                  class="px-4 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs font-medium text-slate-300 hover:text-white">
            Batal
          </button>
          <button type="submit" :disabled="saving"
                  class="px-4 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 disabled:opacity-50 text-slate-950 font-semibold text-xs">
            Simpan Password
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ===================================================================== -->
  <!-- MODAL: KONFIRMASI RESET, HAPUS SUBNET, USER & TEMPLATE                -->
  <!-- ===================================================================== -->
  <div x-show="showResetConfirm" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div @click="showResetConfirm = false" class="fixed inset-0 bg-black/75 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-md rounded-2xl bg-noc-card border border-rose-500/30 shadow-2xl p-6 space-y-4 z-10">
      <h3 class="text-base font-bold text-white">Reset ke Data Topologi Awal?</h3>
      <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
        Semua data di database MySQL akan dikembalikan ke data baseline topologi ISP (VLAN 99, 1926, 112, 113, 114, 400, 440, dan Local Admin). Pastikan sudah <span class="text-sky-400 font-medium">Export JSON</span> jika ada catatan baru.
      </p>
      <div class="flex items-center justify-end gap-2 pt-2">
        <button @click="showResetConfirm = false"
                class="px-4 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs font-medium text-slate-300 hover:text-white">
          Batal
        </button>
        <button @click="resetToDefault()" :disabled="saving"
                class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 disabled:opacity-50 text-white font-semibold text-xs">
          Ya, Reset Sekarang
        </button>
      </div>
    </div>
  </div>

  <div x-show="subnetToDelete !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div @click="subnetToDelete = null" class="fixed inset-0 bg-black/75 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-md rounded-2xl bg-noc-card border border-rose-500/30 shadow-2xl p-6 space-y-4 z-10">
      <h3 class="text-base font-bold text-white">Hapus Subnet &amp; Seluruh IP di Dalamnya?</h3>
      <p class="text-xs sm:text-sm text-slate-300">
        Anda akan menghapus <span class="font-mono font-semibold text-rose-300" x-text="subnetToDelete?.vlan + ' (' + subnetToDelete?.cidr + ')'"></span> beserta daftar host IP di dalamnya dari database.
      </p>
      <div class="flex items-center justify-end gap-2 pt-2">
        <button @click="subnetToDelete = null"
                class="px-4 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs font-medium text-slate-300 hover:text-white">
          Batal
        </button>
        <button @click="executeDeleteSubnet()" :disabled="saving"
                class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 disabled:opacity-50 text-white font-semibold text-xs">
          Hapus Permanen
        </button>
      </div>
    </div>
  </div>

  <div x-show="userToDelete !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div @click="userToDelete = null" class="fixed inset-0 bg-black/75 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-md rounded-2xl bg-noc-card border border-rose-500/30 shadow-2xl p-6 space-y-4 z-10">
      <h3 class="text-base font-bold text-white">Hapus Akun User?</h3>
      <p class="text-xs sm:text-sm text-slate-300">
        Anda akan menghapus akun <span class="font-semibold text-rose-300" x-text="userToDelete?.name + ' (@' + userToDelete?.username + ')'"></span> secara permanen.
      </p>
      <div class="flex items-center justify-end gap-2 pt-2">
        <button @click="userToDelete = null"
                class="px-4 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs font-medium text-slate-300 hover:text-white">
          Batal
        </button>
        <button @click="executeDeleteUser()" :disabled="saving"
                class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 disabled:opacity-50 text-white font-semibold text-xs">
          Hapus User
        </button>
      </div>
    </div>
  </div>

  <div x-show="templateToDelete !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div @click="templateToDelete = null" class="fixed inset-0 bg-black/75 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-md rounded-2xl bg-noc-card border border-rose-500/30 shadow-2xl p-6 space-y-4 z-10">
      <h3 class="text-base font-bold text-white">Hapus Template Kredensial?</h3>
      <p class="text-xs sm:text-sm text-slate-300">
        Anda akan menghapus template <span class="font-semibold text-rose-300" x-text="templateToDelete?.name"></span>. User yang sudah memakai template ini tetap mempertahankan hak aksesnya saat ini.
      </p>
      <div class="flex items-center justify-end gap-2 pt-2">
        <button @click="templateToDelete = null"
                class="px-4 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs font-medium text-slate-300 hover:text-white">
          Batal
        </button>
        <button @click="executeDeleteTemplate()" :disabled="saving"
                class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 disabled:opacity-50 text-white font-semibold text-xs">
          Hapus Template
        </button>
      </div>
    </div>
  </div>

  <!-- ===================================================================== -->
  <!-- MODAL: DETAIL LOG AKTIVITAS                                           -->
  <!-- ===================================================================== -->
  <div x-show="selectedLog !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div @click="selectedLog = null" class="fixed inset-0 bg-black/75 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-xl max-h-[88vh] flex flex-col rounded-2xl bg-noc-card border border-noc-border shadow-2xl z-10 overflow-hidden">
      <div class="px-6 py-4 bg-noc-bg/90 border-b border-noc-border flex items-center justify-between shrink-0">
        <div>
          <h3 class="text-base font-bold text-white">Detail Log Aktivitas</h3>
          <p class="text-xs font-mono text-slate-400 mt-0.5" x-text="'#' + (selectedLog?.id || '') + ' • ' + (selectedLog?.created_at || '')"></p>
        </div>
        <button @click="selectedLog = null" class="text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <div x-show="selectedLog" class="flex-1 overflow-y-auto p-6 space-y-4 text-xs">
        <div class="flex flex-wrap items-center gap-2">
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-md font-semibold border"
                :class="logModuleBadgeClass(selectedLog?.module)"
                x-text="logModuleLabel(selectedLog?.module)"></span>
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-mono border"
                :class="logSeverityBadgeClass(selectedLog?.severity)"
                x-text="selectedLog?.action"></span>
          <span x-show="selectedLog?.subject_label" class="font-mono font-semibold text-sky-300" x-text="selectedLog?.subject_label"></span>
        </div>

        <div class="rounded-xl bg-noc-bg border border-noc-border p-3.5 text-slate-200 leading-relaxed" x-text="selectedLog?.description"></div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="rounded-xl bg-noc-bg border border-noc-border p-3">
            <p class="text-[10px] uppercase tracking-wider text-slate-500">Pelaku</p>
            <p class="font-semibold text-white mt-1" x-text="selectedLog?.actor_name"></p>
            <p class="font-mono text-[11px] text-slate-400" x-text="(selectedLog?.actor_username ? '@' + selectedLog.actor_username : '-') + (selectedLog?.actor_role ? ' (' + selectedLog.actor_role + ')' : '')"></p>
          </div>
          <div class="rounded-xl bg-noc-bg border border-noc-border p-3">
            <p class="text-[10px] uppercase tracking-wider text-slate-500">Alamat IP &amp; Client</p>
            <p class="font-mono text-sky-300 mt-1" x-text="selectedLog?.ip_address || '-'"></p>
            <p class="text-[11px] text-slate-400 truncate mt-0.5" :title="selectedLog?.user_agent" x-text="selectedLog?.user_agent || '-'"></p>
          </div>
        </div>

        <div x-show="selectedLog?.properties" class="space-y-1.5">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Metadata / Perubahan Data</p>
          <pre class="rounded-xl bg-noc-bg border border-noc-border p-3.5 font-mono text-[11px] text-emerald-300 overflow-x-auto"
               x-text="selectedLog?.properties ? JSON.stringify(selectedLog.properties, null, 2) : ''"></pre>
        </div>
      </div>

      <div class="px-6 py-3.5 bg-noc-bg/90 border-t border-noc-border flex justify-end shrink-0">
        <button @click="selectedLog = null"
                class="px-4 py-2 rounded-xl bg-noc-card hover:bg-slate-800 border border-noc-border text-xs font-medium text-slate-200">
          Tutup
        </button>
      </div>
    </div>
  </div>

  <!-- ===================================================================== -->
  <!-- MODAL: BERSIHKAN LOG AKTIVITAS (ADMIN ONLY)                           -->
  <!-- ===================================================================== -->
  <div x-show="purgeLogsModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div @click="purgeLogsModalOpen = false" class="fixed inset-0 bg-black/75 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-md rounded-2xl bg-noc-card border border-rose-500/30 shadow-2xl p-6 space-y-4 z-10">
      <h3 class="text-base font-bold text-white">Bersihkan Log Aktivitas</h3>
      <p class="text-xs text-slate-300 leading-relaxed">
        Pilih rentang retensi log yang ingin dihapus dari database MySQL. Disarankan melakukan <span class="text-emerald-400 font-medium">Export CSV</span> terlebih dahulu sebagai arsip audit.
      </p>

      <div>
        <label class="block text-xs font-medium text-slate-300 mb-1.5">Rentang Penghapusan</label>
        <select x-model.number="purgeDays"
                class="w-full px-3.5 py-2.5 rounded-xl bg-noc-bg border border-noc-border text-sm text-white focus:outline-none focus:border-rose-500">
          <option value="90">Hapus log lebih lama dari 90 hari</option>
          <option value="30">Hapus log lebih lama dari 30 hari</option>
          <option value="7">Hapus log lebih lama dari 7 hari</option>
          <option value="0">Hapus seluruh log aktivitas</option>
        </select>
      </div>

      <div class="flex items-center justify-end gap-2 pt-2">
        <button @click="purgeLogsModalOpen = false"
                class="px-4 py-2 rounded-xl bg-noc-bg border border-noc-border text-xs font-medium text-slate-300 hover:text-white">
          Batal
        </button>
        <button @click="purgeActivityLogs()" :disabled="saving"
                class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 disabled:opacity-50 text-white font-semibold text-xs">
          Jalankan Pembersihan
        </button>
      </div>
    </div>
  </div>
