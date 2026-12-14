@extends('layouts.app')

@section('title', 'Login — NOC IPAM ISP')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12 relative overflow-hidden">
    <!-- Subtle background glow -->
    <div class="pointer-events-none fixed inset-0 overflow-hidden">
        <div class="absolute -top-40 -left-40 w-96 h-96 rounded-full bg-sky-500/10 blur-3xl"></div>
        <div class="absolute -bottom-40 -right-40 w-96 h-96 rounded-full bg-indigo-500/10 blur-3xl"></div>
    </div>

    <div class="relative w-full max-w-md space-y-6">
        <!-- Brand Header -->
        <div class="text-center space-y-2">
            <div class="mx-auto w-14 h-14 rounded-2xl bg-sky-500/10 border border-sky-500/30 flex items-center justify-center text-sky-400 shadow-lg shadow-sky-500/10">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                </svg>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white">NOC IPAM</h1>
            <p class="text-xs sm:text-sm text-slate-400">Inventaris Alamat IP, VLAN &amp; Subnet Calculator ISP</p>
        </div>

        <!-- Login Card -->
        <div class="rounded-2xl bg-noc-card border border-noc-border shadow-2xl p-6 sm:p-8 space-y-6">
            <div>
                <h2 class="text-base font-semibold text-white">Masuk ke Dashboard</h2>
                <p class="text-xs text-slate-400 mt-1">Gunakan kredensial akun Admin atau NOC yang telah terdaftar</p>
            </div>

            @if ($errors->any())
                <div class="rounded-xl bg-rose-950/50 border border-rose-500/40 px-4 py-3 text-xs text-rose-200 space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="login" class="block text-xs font-medium text-slate-300 mb-1.5">Username atau Email</label>
                    <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus
                           placeholder="mis. admin atau noc@noc-ipam.local"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-noc-bg border border-noc-border text-sm text-white placeholder-slate-500 focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition" />
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium text-slate-300 mb-1.5">Password</label>
                    <input id="password" name="password" type="password" required
                           placeholder="Masukkan password"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-noc-bg border border-noc-border text-sm text-white placeholder-slate-500 focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition" />
                </div>

                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}
                               class="rounded border-noc-border bg-noc-bg text-sky-500 focus:ring-sky-500/30" />
                        Ingat sesi saya
                    </label>
                    <span class="text-[11px] font-mono text-slate-500">MySQL Auth</span>
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 font-semibold text-sm transition shadow-lg shadow-sky-500/20">
                    Masuk Dashboard
                </button>
            </form>
        </div>

        <p class="text-center text-xs text-slate-500">
            NOC IPAM • Role-Based Access Control (<span class="font-mono text-slate-400">Admin</span> &amp; <span class="font-mono text-slate-400">NOC</span>)
        </p>
    </div>
</div>
@endsection
