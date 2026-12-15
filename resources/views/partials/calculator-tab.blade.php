    <!-- ===================================================================== -->
    <!-- TAB 2: SUBNET CALCULATOR & VLSM SPLITTER                              -->
    <!-- ===================================================================== -->
    <div x-show="activeTab === 'calculator' && can('calculator.use')" x-cloak class="space-y-5">

      <!-- Input & Live Subnet Calculation Card -->
      <section class="rounded-2xl bg-noc-card border border-noc-border p-5 sm:p-6 space-y-5 shadow-xl">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-noc-border pb-4">
          <div>
            <h2 class="text-base sm:text-lg font-bold text-white">IPv4 Subnet &amp; Prefix Calculator</h2>
            <p class="text-xs text-slate-400 mt-0.5">Hitung cepat blok PTP (/30, /31), Transit (/29), maupun segmen distribusi (/24) lalu kirim langsung ke IPAM</p>
          </div>
          <!-- Quick Presets -->
          <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-[11px] text-slate-400 mr-1">Preset:</span>
            <button @click="applyCalcPreset(30)"
                    class="px-2.5 py-1 rounded-lg text-xs font-mono font-semibold border transition"
                    :class="calcCidr === 30 ? 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40' : 'bg-noc-bg text-slate-300 border-noc-border hover:border-slate-600'">
              /30 PTP
            </button>
            <button @click="applyCalcPreset(29)"
                    class="px-2.5 py-1 rounded-lg text-xs font-mono font-semibold border transition"
                    :class="calcCidr === 29 ? 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40' : 'bg-noc-bg text-slate-300 border-noc-border hover:border-slate-600'">
              /29 Transit
            </button>
            <button @click="applyCalcPreset(24)"
                    class="px-2.5 py-1 rounded-lg text-xs font-mono font-semibold border transition"
                    :class="calcCidr === 24 ? 'bg-sky-500/20 text-sky-300 border-sky-500/40' : 'bg-noc-bg text-slate-300 border-noc-border hover:border-slate-600'">
              /24 Mgmt/Pool
            </button>
          </div>
        </div>

        <!-- Input IP & CIDR Selector -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
          <div :class="can('subnets.create') ? 'md:col-span-5' : 'md:col-span-7'">
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Alamat IPv4 (Host atau Network)</label>
            <input type="text" x-model="calcIp" placeholder="mis. 172.24.25.0 atau 10.10.2.1"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-noc-bg border font-mono text-sm text-white focus:outline-none transition"
                   :class="calcResult.valid ? 'border-noc-border focus:border-sky-500' : 'border-rose-500/60 focus:border-rose-500'" />
          </div>

          <div :class="can('subnets.create') ? 'md:col-span-4' : 'md:col-span-5'">
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Prefix / CIDR (/8 – /32)</label>
            <select x-model.number="calcCidr"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-noc-bg border border-noc-border font-mono text-sm text-white focus:outline-none focus:border-sky-500">
              <template x-for="p in cidrOptions" :key="p.prefix">
                <option :value="p.prefix" x-text="'/' + p.prefix + ' — ' + p.mask"></option>
              </template>
            </select>
          </div>

          <div x-show="can('subnets.create')" class="md:col-span-3">
            <button @click="sendCalculatedToIpam()" :disabled="!calcResult.valid"
                    class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-sky-500 hover:bg-sky-400 disabled:opacity-40 disabled:cursor-not-allowed text-slate-950 font-semibold text-xs sm:text-sm transition shadow-lg shadow-sky-500/20">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
              + Add to IPAM
            </button>
          </div>
        </div>

        <!-- Validation Error -->
        <div x-show="!calcResult.valid" x-cloak class="p-3 rounded-xl bg-rose-950/40 border border-rose-500/30 text-xs text-rose-300">
          Format alamat IPv4 tidak valid. Masukkan 4 oktet angka 0–255 (contoh: <span class="font-mono">172.24.25.0</span>).
        </div>

        <!-- Live Result Grid -->
        <div x-show="calcResult.valid" class="space-y-4 pt-2">
          <!-- Primary CIDR Banner -->
          <div class="p-3.5 rounded-xl bg-noc-bg border border-noc-border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-center gap-2.5">
              <span class="text-xs text-slate-400">Normalized Network CIDR:</span>
              <span class="font-mono text-base font-bold text-sky-400" x-text="calcResult.networkCidr"></span>
              <button @click="copyToClipboard(calcResult.networkCidr)" title="Salin Network CIDR"
                      class="p-1.5 rounded-lg bg-noc-card hover:bg-slate-800 border border-noc-border text-slate-300 hover:text-white transition">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
              </button>
            </div>
            <span class="text-xs font-mono text-slate-400" x-text="calcResult.rfcNote"></span>
          </div>

          <!-- 8 Parameter Grid -->
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <!-- Network Address -->
            <div class="p-3.5 rounded-xl bg-noc-bg/80 border border-noc-border flex items-center justify-between gap-2">
              <div>
                <p class="text-[11px] uppercase tracking-wider text-slate-400">Network Address</p>
                <p class="font-mono text-sm sm:text-base font-bold text-white mt-0.5" x-text="calcResult.network"></p>
              </div>
              <button @click="copyToClipboard(calcResult.network)" class="p-1.5 rounded-lg hover:bg-slate-800 text-slate-400 hover:text-white transition" title="Salin">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
              </button>
            </div>

            <!-- Broadcast Address -->
            <div class="p-3.5 rounded-xl bg-noc-bg/80 border border-noc-border flex items-center justify-between gap-2">
              <div>
                <p class="text-[11px] uppercase tracking-wider text-slate-400">Broadcast Address</p>
                <p class="font-mono text-sm sm:text-base font-bold text-amber-300 mt-0.5" x-text="calcResult.broadcast"></p>
              </div>
              <button x-show="calcResult.broadcast !== 'N/A (RFC 3021)' && calcResult.broadcast !== 'N/A (Host /32)'"
                      @click="copyToClipboard(calcResult.broadcast)" class="p-1.5 rounded-lg hover:bg-slate-800 text-slate-400 hover:text-white transition" title="Salin">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
              </button>
            </div>

            <!-- Subnet Mask -->
            <div class="p-3.5 rounded-xl bg-noc-bg/80 border border-noc-border flex items-center justify-between gap-2">
              <div>
                <p class="text-[11px] uppercase tracking-wider text-slate-400">Subnet Mask</p>
                <p class="font-mono text-sm sm:text-base font-bold text-slate-200 mt-0.5" x-text="calcResult.mask"></p>
              </div>
              <button @click="copyToClipboard(calcResult.mask)" class="p-1.5 rounded-lg hover:bg-slate-800 text-slate-400 hover:text-white transition" title="Salin">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
              </button>
            </div>

            <!-- Wildcard Mask -->
            <div class="p-3.5 rounded-xl bg-noc-bg/80 border border-noc-border flex items-center justify-between gap-2">
              <div>
                <p class="text-[11px] uppercase tracking-wider text-slate-400">Wildcard Mask (OSPF/ACL)</p>
                <p class="font-mono text-sm sm:text-base font-bold text-indigo-300 mt-0.5" x-text="calcResult.wildcard"></p>
              </div>
              <button @click="copyToClipboard(calcResult.wildcard)" class="p-1.5 rounded-lg hover:bg-slate-800 text-slate-400 hover:text-white transition" title="Salin">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
              </button>
            </div>

            <!-- First Usable Host -->
            <div class="p-3.5 rounded-xl bg-noc-bg/80 border border-noc-border flex items-center justify-between gap-2">
              <div>
                <p class="text-[11px] uppercase tracking-wider text-slate-400">First Usable (Gateway)</p>
                <p class="font-mono text-sm sm:text-base font-bold text-emerald-400 mt-0.5" x-text="calcResult.firstUsable"></p>
              </div>
              <button @click="copyToClipboard(calcResult.firstUsable)" class="p-1.5 rounded-lg hover:bg-slate-800 text-slate-400 hover:text-white transition" title="Salin">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
              </button>
            </div>

            <!-- Last Usable Host -->
            <div class="p-3.5 rounded-xl bg-noc-bg/80 border border-noc-border flex items-center justify-between gap-2">
              <div>
                <p class="text-[11px] uppercase tracking-wider text-slate-400">Last Usable (Peer/End)</p>
                <p class="font-mono text-sm sm:text-base font-bold text-emerald-400 mt-0.5" x-text="calcResult.lastUsable"></p>
              </div>
              <button @click="copyToClipboard(calcResult.lastUsable)" class="p-1.5 rounded-lg hover:bg-slate-800 text-slate-400 hover:text-white transition" title="Salin">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
              </button>
            </div>

            <!-- Total IPs -->
            <div class="p-3.5 rounded-xl bg-noc-bg/80 border border-noc-border">
              <p class="text-[11px] uppercase tracking-wider text-slate-400">Total Alamat IP</p>
              <p class="font-mono text-sm sm:text-base font-bold text-white mt-0.5" x-text="calcResult.totalIps.toLocaleString('id-ID')"></p>
            </div>

            <!-- Usable Hosts -->
            <div class="p-3.5 rounded-xl bg-noc-bg/80 border border-noc-border">
              <p class="text-[11px] uppercase tracking-wider text-slate-400">Usable Hosts</p>
              <p class="font-mono text-sm sm:text-base font-bold text-sky-300 mt-0.5" x-text="calcResult.usableHosts.toLocaleString('id-ID')"></p>
            </div>
          </div>
        </div>
      </section>

      <!-- Subnet Splitter (VLSM / Sub-block Breakdown) -->
      <section x-show="calcResult.valid && calcCidr < 32" class="rounded-2xl bg-noc-card border border-noc-border overflow-hidden shadow-xl">
        <div class="px-5 py-4 border-b border-noc-border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
          <div>
            <h3 class="text-base font-bold text-white">Subnet Splitter (VLSM Sub-Blocks)</h3>
            <p class="text-xs text-slate-400">
              Pecah blok induk <span class="font-mono text-sky-400" x-text="calcResult.networkCidr"></span> menjadi segmen lebih kecil (mis. alokasi link PTP <span class="font-mono">/30</span> atau Transit <span class="font-mono">/29</span>)
            </p>
          </div>

          <div class="flex items-center gap-2.5">
            <label class="text-xs font-medium text-slate-300 whitespace-nowrap">Target Prefix:</label>
            <select x-model.number="splitTargetCidr"
                    class="px-3 py-2 rounded-xl bg-noc-bg border border-noc-border font-mono text-xs sm:text-sm text-white focus:outline-none focus:border-sky-500">
              <template x-for="tp in availableSplitPrefixes" :key="tp">
                <option :value="tp" x-text="'/' + tp + ' (' + Math.pow(2, tp - calcCidr) + ' subnet)'"></option>
              </template>
            </select>
          </div>
        </div>

        <!-- Warning jika jumlah pecahan dibatasi tampilan -->
        <div x-show="splitMeta.truncated" x-cloak class="px-5 py-2.5 bg-amber-950/30 border-b border-amber-500/20 text-xs text-amber-300">
          Total pecahan adalah <span class="font-mono font-bold" x-text="splitMeta.totalBlocks.toLocaleString('id-ID')"></span> subnet. Menampilkan <span class="font-mono font-bold">256</span> blok pertama agar browser tetap ringan.
        </div>

        <div class="overflow-x-auto max-h-[460px]">
          <table class="w-full text-left border-collapse">
            <thead class="sticky top-0 z-10 bg-noc-bg border-b border-noc-border text-[11px] font-semibold uppercase tracking-wider text-slate-400">
              <tr>
                <th class="py-3 px-4 w-14">#</th>
                <th class="py-3 px-4">Subnet CIDR</th>
                <th class="py-3 px-4">Usable Host Range (Gateway – Peer)</th>
                <th class="py-3 px-4">Broadcast</th>
                <th x-show="can('subnets.create')" class="py-3 px-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-noc-border text-xs sm:text-sm">
              <template x-for="block in splitBlocks" :key="block.cidr">
                <tr class="hover:bg-noc-panel/70 transition">
                  <td class="py-3 px-4 font-mono text-xs text-slate-500" x-text="block.index"></td>
                  <td class="py-3 px-4 whitespace-nowrap">
                    <div class="flex items-center gap-2">
                      <span class="font-mono font-semibold text-sky-300" x-text="block.cidr"></span>
                      <button @click="copyToClipboard(block.cidr)" title="Salin Subnet CIDR"
                              class="p-1 rounded hover:bg-slate-700 text-slate-400 hover:text-white transition">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                      </button>
                    </div>
                  </td>
                  <td class="py-3 px-4 font-mono text-xs text-emerald-300 whitespace-nowrap" x-text="block.range"></td>
                  <td class="py-3 px-4 font-mono text-xs text-slate-400 whitespace-nowrap" x-text="block.broadcast"></td>
                  <td x-show="can('subnets.create')" class="py-3 px-4 whitespace-nowrap text-right">
                    <button @click="sendSplitBlockToIpam(block)"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-sky-500/15 hover:bg-sky-500 text-sky-300 hover:text-slate-950 border border-sky-500/30 font-semibold text-xs transition">
                      + Add to IPAM
                    </button>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </section>

    </div>
