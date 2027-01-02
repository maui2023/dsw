@extends('layouts.app')
@section('title', 'Log Keselamatan & Login — RKAT')
@section('page_title', 'Log Keselamatan')

@section('content')
<div class="space-y-5">
    {{-- Header --}}
    <section class="rounded-2xl bg-gradient-to-br from-slate-900 via-teal-950 to-slate-900 text-white p-5 md:p-6 shadow-md space-y-4">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-white/15 text-[11px] font-semibold mb-2">
                <span>Audit Keselamatan</span>
                <span>&bull;</span>
                <span>Had OTP: {{ \App\Models\User::DAILY_OTP_LIMIT }}x / hari</span>
            </div>
            <h2 class="text-lg md:text-2xl font-bold">Log Masuk &amp; Aktiviti OTP</h2>
            <p class="text-xs sm:text-sm text-teal-100/80 mt-0.5">
                {{ $user->isSuperadmin() ? 'Pemantauan keselamatan merentas semua RKAT (masa tempatan MYT).' : 'Pemantauan keselamatan bagi ' . ($user->rkat?->name ?? 'RKAT anda') . ' sahaja (masa tempatan MYT).' }}
            </p>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 pt-3 border-t border-white/15 text-xs">
            <div class="rounded-xl bg-white/10 p-3">
                <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Login Berjaya Hari Ini</div>
                <div class="text-xl font-extrabold text-emerald-300 mt-0.5">{{ $stats['logins_today'] }}</div>
            </div>
            <div class="rounded-xl bg-white/10 p-3">
                <div class="text-teal-100/80 text-[10px] uppercase font-semibold">OTP Diminta Hari Ini</div>
                <div class="text-xl font-extrabold text-sky-300 mt-0.5">{{ $stats['otp_today'] }}</div>
            </div>
            <div class="rounded-xl bg-white/10 p-3">
                <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Disekat Had 3x/Hari</div>
                <div class="text-xl font-extrabold text-rose-300 mt-0.5">{{ $stats['blocked_today'] }}</div>
            </div>
            <div class="rounded-xl bg-white/10 p-3">
                <div class="text-teal-100/80 text-[10px] uppercase font-semibold">OTP Gagal Hari Ini</div>
                <div class="text-xl font-extrabold text-amber-300 mt-0.5">{{ $stats['failed_today'] }}</div>
            </div>
        </div>
    </section>

    {{-- Tab Switcher --}}
    <div class="grid grid-cols-2 gap-2 bg-slate-200/70 p-1 rounded-2xl">
        <a href="{{ route('security.logs.index', array_filter(['tab' => 'logs', 'rkat_id' => $user->isSuperadmin() ? $selectedRkatId : null])) }}"
           class="touch-target flex items-center justify-center rounded-xl py-2.5 text-xs sm:text-sm font-bold transition {{ $tab === 'logs' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            Aktiviti Login &amp; OTP
        </a>
        <a href="{{ route('security.logs.index', array_filter(['tab' => 'last_login', 'rkat_id' => $user->isSuperadmin() ? $selectedRkatId : null])) }}"
           class="touch-target flex items-center justify-center rounded-xl py-2.5 text-xs sm:text-sm font-bold transition {{ $tab === 'last_login' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            Log Masuk Terakhir Pengguna
        </a>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('security.logs.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-wrap gap-2.5">
        <input type="hidden" name="tab" value="{{ $tab }}">
        @if($user->isSuperadmin() && $rkats->count() > 1)
            <select name="rkat_id" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Semua RKAT</option>
                @foreach($rkats as $rk)
                    <option value="{{ $rk->id }}" @selected($selectedRkatId === $rk->id)>{{ $rk->name }}</option>
                @endforeach
            </select>
        @endif
        @if($tab === 'logs')
            <select name="event" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="all" @selected($eventFilter === 'all')>Semua Aktiviti</option>
                <option value="login_success" @selected($eventFilter === 'login_success')>Log Masuk Berjaya</option>
                <option value="otp_requested" @selected($eventFilter === 'otp_requested')>OTP Diminta</option>
                <option value="otp_blocked_daily_limit" @selected($eventFilter === 'otp_blocked_daily_limit')>Disekat Had 3x/Hari</option>
                <option value="otp_failed" @selected($eventFilter === 'otp_failed')>OTP Gagal</option>
                <option value="logout" @selected($eventFilter === 'logout')>Log Keluar</option>
            </select>
            <select name="type" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="all" @selected($typeFilter === 'all')>Semua Jenis</option>
                <option value="resident" @selected($typeFilter === 'resident')>Penghuni</option>
                <option value="staff" @selected($typeFilter === 'staff')>Staf / Admin</option>
            </select>
        @endif
        <input name="q" type="text" value="{{ $search }}" placeholder="Cari nama, unit, IP, telefon..."
               class="flex-1 min-w-[180px] touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">
            Tapis
        </button>
    </form>

    @if($tab === 'logs')
        <section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Masa (MYT)</th>
                            <th class="py-3 px-3">Pengguna</th>
                            <th class="py-3 px-3">Aktiviti</th>
                            <th class="py-3 px-3">IP &amp; Peranti</th>
                            <th class="py-3 px-4">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($logs as $log)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4 whitespace-nowrap font-mono text-slate-700">
                                    {{ $log->created_at?->timezone('Asia/Kuala_Lumpur')->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-slate-900">{{ $log->user?->name ?? 'Tidak Diketahui' }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ strtoupper($log->role ?? $log->login_type) }}
                                        @if($log->identifier) &bull; {{ $log->identifier }} @endif
                                        @if($log->phone_masked) &bull; <span class="font-mono">{{ $log->phone_masked }}</span> @endif
                                    </div>
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $log->eventBadgeClasses() }}">
                                        {{ $log->eventLabel() }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 max-w-[220px]">
                                    <div class="font-mono text-slate-700">{{ $log->ip_address ?: '-' }}</div>
                                    <div class="text-[10px] text-slate-400 truncate" title="{{ $log->user_agent }}">{{ $log->user_agent ?: '-' }}</div>
                                </td>
                                <td class="py-3 px-4 text-slate-600 max-w-[220px]">{{ $log->notes ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 px-4 text-center text-sm text-slate-500">Belum ada rekod log keselamatan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div>{{ $logs->links() }}</div>
    @else
        <section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Pengguna</th>
                            <th class="py-3 px-3">Peranan / Unit</th>
                            <th class="py-3 px-3">Log Masuk Terakhir (MYT)</th>
                            <th class="py-3 px-4">IP Terakhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($usersLastLogin as $u)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900">{{ $u->name }}</div>
                                    @if($user->isSuperadmin() && $u->rkat)
                                        <div class="text-[10px] text-slate-500">{{ $u->rkat->name }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 uppercase">{{ $u->role }}</span>
                                    @if($u->currentOccupancy?->unit)
                                        <span class="ml-1 font-semibold text-teal-700">{{ $u->currentOccupancy->unit->unit_code }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap font-mono {{ $u->last_login_at ? 'text-emerald-800 font-semibold' : 'text-slate-400' }}">
                                    {{ $u->last_login_at ? $u->last_login_at->timezone('Asia/Kuala_Lumpur')->format('d/m/Y H:i') : 'Belum pernah' }}
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-600">
                                    {{ $u->last_login_ip ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 px-4 text-center text-sm text-slate-500">Tiada pengguna ditemui.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div>{{ $usersLastLogin->links() }}</div>
    @endif
</div>
@endsection
