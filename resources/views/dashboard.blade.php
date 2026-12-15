@extends('layouts.app')

@section('title', 'NOC IPAM — Manajemen Alamat IP & VLAN ISP')

@section('body_attrs')
    x-data="ipamApp(@js($initialData))" x-init="init()"
@endsection

@section('content')
  <!-- Toast / Notifikasi Non-Blocking -->
  <div x-show="toast.show" x-cloak
       x-transition:enter="transition ease-out duration-200"
       x-transition:enter-start="opacity-0 translate-y-2"
       x-transition:enter-end="opacity-100 translate-y-0"
       x-transition:leave="transition ease-in duration-150"
       x-transition:leave-start="opacity-100 translate-y-0"
       x-transition:leave-end="opacity-0 translate-y-2"
       class="fixed bottom-5 right-5 z-50 flex items-center gap-3 px-4 py-3 rounded-xl border shadow-2xl backdrop-blur-md"
       :class="{
         'bg-emerald-950/90 border-emerald-500/40 text-emerald-200': toast.type === 'success',
         'bg-sky-950/90 border-sky-500/40 text-sky-200': toast.type === 'info',
         'bg-amber-950/90 border-amber-500/40 text-amber-200': toast.type === 'warning',
         'bg-rose-950/90 border-rose-500/40 text-rose-200': toast.type === 'error'
       }">
    <svg x-show="toast.type === 'success'" class="w-5 h-5 text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
    <svg x-show="toast.type === 'info'" class="w-5 h-5 text-sky-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <svg x-show="toast.type === 'warning' || toast.type === 'error'" class="w-5 h-5 text-amber-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
    <span class="text-sm font-medium" x-text="toast.message"></span>
  </div>

  <!-- Mobile Sidebar Backdrop -->
  <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
       x-transition:enter="transition-opacity ease-out duration-200"
       x-transition:enter-start="opacity-0"
       x-transition:enter-end="opacity-100"
       x-transition:leave="transition-opacity ease-in duration-150"
       x-transition:leave-start="opacity-100"
       x-transition:leave-end="opacity-0"
       class="fixed inset-0 z-30 bg-black/70 backdrop-blur-sm lg:hidden"></div>

  <!-- ===================================================================== -->
  <!-- SIDEBAR NAVIGASI UTAMA                                                -->
  <!-- ===================================================================== -->
  <aside class="fixed inset-y-0 left-0 z-40 w-60 bg-noc-card/95 backdrop-blur-md border-r border-noc-border flex flex-col transition-transform duration-200 ease-out lg:translate-x-0"
         :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">

    <!-- Brand Logo -->
    <div class="h-16 px-5 border-b border-noc-border flex items-center justify-between shrink-0">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-sky-500/15 border border-sky-500/30 flex items-center justify-center text-sky-400 shadow-inner">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
          </svg>
        </div>
        <div>
          <h1 class="text-sm font-bold tracking-tight text-white leading-none">NOC IPAM</h1>
          <div class="flex items-center gap-1.5 mt-1">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
            <span class="text-[11px] font-medium text-emerald-400">MySQL Sync</span>
          </div>
        </div>
      </div>

      <button @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-noc-panel">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
    </div>

    <!-- Navigation Links -->
    <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-6">
      <!-- Main Menu -->
      <div class="space-y-1">
        <p class="px-3 text-[10px] font-semibold uppercase tracking-widest text-slate-500 mb-2">Menu Utama</p>

        <button x-show="can('subnets.view')" @click="switchTab('ipam')"
                class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition"
                :class="activeTab === 'ipam' ? 'bg-sky-500/15 text-sky-300 border border-sky-500/30 shadow-sm' : 'text-slate-400 hover:text-white hover:bg-noc-panel/70 border border-transparent'">
          <span class="flex items-center gap-3">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
            IPAM Inventory
          </span>
          <span class="px-2 py-0.5 rounded-md text-[11px] font-mono"
                :class="activeTab === 'ipam' ? 'bg-sky-500/20 text-sky-200' : 'bg-slate-800 text-slate-400'"
                x-text="subnets.length"></span>
        </button>

        <button x-show="can('calculator.use')" @click="switchTab('calculator')"
                class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition"
                :class="activeTab === 'calculator' ? 'bg-sky-500/15 text-sky-300 border border-sky-500/30 shadow-sm' : 'text-slate-400 hover:text-white hover:bg-noc-panel/70 border border-transparent'">
          <span class="flex items-center gap-3">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            Subnet Calculator
          </span>
          <span class="text-[10px] font-mono text-slate-500">VLSM</span>
        </button>

        <button x-show="can('logs.view')" @click="switchTab('logs')"
                class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition"
                :class="activeTab === 'logs' ? 'bg-sky-500/15 text-sky-300 border border-sky-500/30 shadow-sm' : 'text-slate-400 hover:text-white hover:bg-noc-panel/70 border border-transparent'">
          <span class="flex items-center gap-3">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Log Aktivitas
          </span>
          <span class="text-[10px] font-mono text-slate-500">Audit</span>
        </button>
      </div>

      <!-- Admin Section -->
      <div x-show="authUser.is_admin" class="space-y-1">
        <p class="px-3 text-[10px] font-semibold uppercase tracking-widest text-slate-500 mb-2">Administrasi</p>

        <button @click="switchTab('users')"
                class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition"
                :class="activeTab === 'users' ? 'bg-amber-500/15 text-amber-300 border border-amber-500/30 shadow-sm' : 'text-slate-400 hover:text-white hover:bg-noc-panel/70 border border-transparent'">
          <span class="flex items-center gap-3">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            Kelola User
          </span>
          <span class="px-2 py-0.5 rounded-md text-[11px] font-mono"
                :class="activeTab === 'users' ? 'bg-amber-500/20 text-amber-200' : 'bg-slate-800 text-slate-400'"
                x-text="users.length"></span>
        </button>
      </div>

      <!-- Quick Info Card in Sidebar -->
      <div class="mx-1 rounded-2xl bg-noc-bg/80 border border-noc-border p-3.5 space-y-2">
        <div class="flex items-center justify-between text-[11px]">
          <span class="text-slate-400">Database</span>
          <span class="font-mono text-slate-200">{{ config('database.connections.mysql.database') }}</span>
        </div>
        <div class="flex items-center justify-between text-[11px]">
          <span class="text-slate-400">Host Aktif</span>
          <span class="font-mono text-emerald-400 font-semibold" x-text="kpiStats.active + ' IP'"></span>
        </div>
        <div class="flex items-center justify-between text-[11px]">
          <span class="text-slate-400">Sync Terakhir</span>
          <span class="font-mono text-slate-300" x-text="lastSaved"></span>
        </div>
      </div>
    </nav>

    <!-- Sidebar User Profile Footer -->
    <div class="p-3 border-t border-noc-border bg-noc-bg/50 space-y-3 shrink-0">
      <div class="flex items-center gap-3 px-1">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center font-mono text-xs font-bold border shrink-0"
             :class="authUser.is_admin ? 'bg-amber-500/15 text-amber-300 border-amber-500/30' : 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30'"
             x-text="(authUser.name || 'U').slice(0, 2).toUpperCase()"></div>
        <div class="min-w-0 flex-1">
          <p class="text-xs font-semibold text-white truncate" x-text="authUser.name"></p>
          <p class="text-[11px] font-mono truncate"
             :class="authUser.is_admin ? 'text-amber-400' : 'text-indigo-300'"
             x-text="authUser.is_admin ? 'Admin (admin)' : 'NOC (user)'"></p>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-2">
        <button @click="openPasswordModal()"
                class="inline-flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-xl bg-noc-card hover:bg-noc-panel border border-noc-border text-xs font-medium text-slate-300 hover:text-white transition">
          <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
          Password
        </button>

        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit"
                  class="w-full inline-flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-xl bg-noc-card hover:bg-rose-950/60 border border-noc-border hover:border-rose-500/40 text-xs font-medium text-slate-300 hover:text-rose-200 transition">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            Logout
          </button>
        </form>
      </div>
    </div>
  </aside>

  <!-- ===================================================================== -->
  <!-- MAIN WORKSPACE                                                        -->
  <!-- ===================================================================== -->
  <div class="lg:pl-60 flex flex-col min-h-screen">

    <!-- Slim Sticky Top Header -->
    <header class="sticky top-0 z-20 h-16 bg-noc-bg/90 backdrop-blur-md border-b border-noc-border">
      <div class="max-w-[1600px] mx-auto h-full px-4 sm:px-5 lg:px-6 flex items-center justify-between gap-4">

        <!-- Left: Hamburger + Active Page Title -->
        <div class="flex items-center gap-3 min-w-0">
          <button @click="sidebarOpen = true"
                  class="lg:hidden p-2 rounded-xl bg-noc-card border border-noc-border text-slate-300 hover:text-white">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
          </button>
          <div class="min-w-0">
            <h2 class="text-base sm:text-lg font-bold text-white truncate" x-text="activePageMeta.title"></h2>
            <p class="hidden sm:block text-xs text-slate-400 truncate" x-text="activePageMeta.subtitle"></p>
          </div>
        </div>

        <!-- Right: Contextual Actions -->
        <div class="flex items-center gap-2.5 shrink-0">
          <!-- Actions for IPAM Tab -->
          <template x-if="activeTab === 'ipam'">
            <div class="flex items-center gap-2.5">
              <!-- Data & Backup Dropdown -->
              <div x-show="can('data.export') || (can('data.import') && !authUser.has_restricted_scope) || (can('data.reset_default') && !authUser.has_restricted_scope)" class="relative" @click.outside="dataMenuOpen = false">
                <button @click="dataMenuOpen = !dataMenuOpen"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-noc-card hover:bg-noc-panel border border-noc-border text-xs sm:text-sm font-medium text-slate-200 transition">
                  <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                  <span class="hidden sm:inline">Data &amp; Backup</span>
                  <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="dataMenuOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <!-- Dropdown Menu -->
                <div x-show="dataMenuOpen" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="absolute right-0 mt-2 w-52 rounded-2xl bg-noc-card border border-noc-border shadow-2xl py-1.5 z-30">
                  <template x-if="can('data.export')">
                    <div>
                      <button @click="exportJSON(); dataMenuOpen = false"
                              class="w-full px-4 py-2.5 text-left text-xs font-medium text-slate-200 hover:bg-noc-panel flex items-center gap-2.5 transition">
                        <svg class="w-4 h-4 text-sky-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        Export Backup JSON
                      </button>

                      <button @click="exportCSV(); dataMenuOpen = false"
                              class="w-full px-4 py-2.5 text-left text-xs font-medium text-slate-200 hover:bg-noc-panel flex items-center gap-2.5 transition">
                        <svg class="w-4 h-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Export Laporan CSV
                      </button>
                    </div>
                  </template>

                  <template x-if="can('data.import') && !authUser.has_restricted_scope">
                    <label class="cursor-pointer w-full px-4 py-2.5 text-left text-xs font-medium text-slate-200 hover:bg-noc-panel flex items-center gap-2.5 transition">
                      <svg class="w-4 h-4 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                      Import Backup JSON
                      <input type="file" accept=".json" @change="importJSON($event); dataMenuOpen = false" class="hidden" />
                    </label>
                  </template>

                  <template x-if="can('data.reset_default') && !authUser.has_restricted_scope">
                    <div class="border-t border-noc-border mt-1 pt-1">
                      <button @click="showResetConfirm = true; dataMenuOpen = false"
                              class="w-full px-4 py-2.5 text-left text-xs font-medium text-rose-300 hover:bg-rose-950/50 flex items-center gap-2.5 transition">
                        <svg class="w-4 h-4 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Reset Topologi Default
                      </button>
                    </div>
                  </template>
                </div>
              </div>

              <!-- Primary CTA -->
              <button x-show="can('subnets.create')" @click="openSubnetModal()"
                      class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 font-semibold text-xs sm:text-sm transition shadow-lg shadow-sky-500/20">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Subnet</span>
              </button>
            </div>
          </template>

          <!-- Actions for Calculator Tab -->
          <template x-if="activeTab === 'calculator'">
            <div class="flex items-center gap-2">
              <button x-show="can('subnets.create')" @click="sendCalculatedToIpam()" :disabled="!calcResult.valid"
                      class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 disabled:opacity-40 text-slate-950 font-semibold text-xs sm:text-sm transition shadow-lg shadow-sky-500/20">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Add Subnet ke IPAM</span>
              </button>
            </div>
          </template>

          <!-- Actions for Log Aktivitas Tab -->
          <template x-if="activeTab === 'logs' && can('logs.view')">
            <div class="flex items-center gap-2">
              <button @click="loadActivityLogs(activityLogMeta.current_page || 1)" title="Muat Ulang Log"
                      class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-noc-card hover:bg-noc-panel border border-noc-border text-xs font-medium text-slate-200 transition">
                <svg class="w-4 h-4 text-sky-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span class="hidden sm:inline">Refresh</span>
              </button>

              <button @click="exportActivityLogsCsv()"
                      class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-noc-card hover:bg-noc-panel border border-noc-border text-xs font-medium text-slate-200 transition">
                <svg class="w-4 h-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span class="hidden sm:inline">Export CSV</span>
              </button>

              <button x-show="authUser.is_admin" @click="purgeLogsModalOpen = true"
                      class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-rose-950/40 hover:bg-rose-900/50 border border-rose-500/30 text-xs font-medium text-rose-300 transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                <span class="hidden sm:inline">Bersihkan Log</span>
              </button>
            </div>
          </template>

          <!-- Actions for Kelola User Tab -->
          <template x-if="activeTab === 'users' && authUser.is_admin">
            <div class="flex items-center gap-2">
              <button x-show="userSubTab === 'users'" @click="openUserModal()"
                      class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-semibold text-xs sm:text-sm transition shadow-lg shadow-amber-400/20">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah User</span>
              </button>
              <button x-show="userSubTab === 'templates'" @click="openTemplateModal()"
                      class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 font-semibold text-xs sm:text-sm transition shadow-lg shadow-sky-500/20">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Template</span>
              </button>
            </div>
          </template>
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-[1600px] w-full mx-auto px-4 sm:px-5 lg:px-6 py-5 space-y-5">
      @include('partials.ipam-tab')
      @include('partials.calculator-tab')
      @include('partials.logs-tab')
      @if(auth()->user()?->isAdmin())
        @include('partials.users-tab')
      @endif
    </main>

    <!-- Clean Footer -->
    <footer class="border-t border-noc-border/60 mt-auto">
      <div class="max-w-[1600px] mx-auto px-4 sm:px-5 lg:px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
        <p>NOC IPAM Dashboard • Terhubung ke MySQL (<span class="font-mono text-slate-400">{{ config('database.connections.mysql.database') }}</span>)</p>
        <p>Sinkronisasi terakhir: <span class="font-mono text-slate-400" x-text="lastSaved"></span></p>
      </div>
    </footer>
  </div>

  @include('partials.modals')
@endsection
