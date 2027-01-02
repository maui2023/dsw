<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f766e">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Desa Setia Wira">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>@yield('title', 'RKAT Desa Setia Wira')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased min-h-dvh">
@auth
@php
    $navUser = auth()->user();
    $isPhotoLocked = $navUser->needsPhotoRenewal();
    $isManageMode = in_array($navUser->role, ['admin', 'manager'], true) && session('view_mode', 'manage') === 'manage';
    $isExactKetuaBlok = ! $isPhotoLocked && ! $isManageMode && ! $navUser->isSuperadmin() && $navUser->isExactKetuaBlok();
    $isBendahari = ! $isPhotoLocked && ! $isManageMode && ! $navUser->isSuperadmin() && $navUser->isBendahari();
    $isSetiausaha = ! $isPhotoLocked && ! $isManageMode && ! $navUser->isSuperadmin() && $navUser->isSetiausaha();
    $centerAjkRole = $isExactKetuaBlok ? 'ketua' : ($isBendahari ? 'bendahari' : ($isSetiausaha ? 'setiausaha' : null));
@endphp
<div class="min-h-dvh flex flex-col md:flex-row">
    {{-- Desktop Sidebar --}}
    <aside class="hidden md:flex md:w-64 md:flex-col md:fixed md:inset-y-0 bg-slate-900 text-slate-100">
        <div class="px-5 py-5 border-b border-slate-800 flex items-center gap-3">
            <img src="/icons/logo-rkat.png" alt="Logo RKAT" class="w-10 h-10 object-contain shrink-0">
            <div class="min-w-0">
                <div class="font-semibold text-sm truncate">{{ $navUser->rkat?->name ?? 'Desa Setia Wira' }}</div>
                <div class="text-xs text-slate-400 uppercase tracking-wider">{{ $navUser->role }}</div>
            </div>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1" aria-label="Navigasi Utama">
            @if(!$isPhotoLocked)
                @if($isManageMode)
                    <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('manager.houses') }}" @if(request()->routeIs('manager.houses')) aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('manager.houses') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Rumah</span>
                    </a>

                    <a href="{{ route('manager.residents') }}" @if(request()->routeIs('manager.residents')) aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('manager.residents') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Penghuni</span>
                    </a>

                    <a href="{{ route('profile.show') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('profile.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span>Profil</span>
                    </a>

                    <div class="pt-4 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Lain-lain</div>
                    <a href="{{ route('polls.index') }}" @if(request()->routeIs('polls.*')) aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('polls.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Undian</span>
                    </a>

                    @if($isExactKetuaBlok)
                        <a href="{{ route('handover.index') }}" @if(request()->routeIs('handover.*')) aria-current="page" @endif
                           class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('handover.*') ? 'bg-amber-500 text-slate-950' : 'text-amber-200 bg-amber-900/40 hover:bg-amber-800/60' }}">
                            <span class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                <span>Serah Tugas</span>
                            </span>
                            <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-amber-400/30">KETUA</span>
                        </a>
                    @endif

                    @if($isSetiausaha)
                        <a href="{{ route('setiausaha.index') }}" @if(request()->routeIs('setiausaha.*')) aria-current="page" @endif
                           class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('setiausaha.*') ? 'bg-teal-600 text-white' : 'text-teal-200 bg-teal-900/40 hover:bg-teal-800/60' }}">
                            <span class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Setiausaha</span>
                            </span>
                            <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-teal-500/30">AJK</span>
                        </a>
                    @endif

                    @if($isBendahari)
                        <a href="{{ route('finance.index') }}" @if(request()->routeIs('finance.*')) aria-current="page" @endif
                           class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('finance.*') ? 'bg-emerald-600 text-white' : 'text-emerald-200 bg-emerald-900/40 hover:bg-emerald-800/60' }}">
                            <span class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <span>Kewangan</span>
                            </span>
                            <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-emerald-500/30">AJK</span>
                        </a>
                    @endif
                    <a href="{{ route('tickets.index') }}" @if(request()->routeIs('tickets.*')) aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('tickets.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Kerosakan</span>
                    </a>
                    <a href="{{ route('finance.index') }}" @if(request()->routeIs('finance.*')) aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('finance.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>Kewangan</span>
                    </a>
                    <a href="{{ route('blocks.index') }}" @if(request()->routeIs('blocks.*')) aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('blocks.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span>Blok A–J</span>
                    </a>
                    @if($navUser->role === 'admin')
                        <a href="{{ route('security.logs.index') }}" @if(request()->routeIs('security.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('security.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                            <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <span>Log Keselamatan</span>
                        </a>
                    @endif
                @else
                    <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>{{ $navUser->isSuperadmin() ? 'Analitik Global' : 'Utama' }}</span>
                    </a>

                    <a href="{{ route('polls.index') }}" @if(request()->routeIs('polls.*')) aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('polls.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Undian</span>
                    </a>

                    @if($isExactKetuaBlok)
                        <a href="{{ route('handover.index') }}" @if(request()->routeIs('handover.*')) aria-current="page" @endif
                           class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('handover.*') ? 'bg-amber-500 text-slate-950' : 'text-amber-200 bg-amber-900/40 hover:bg-amber-800/60' }}">
                            <span class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                <span>Serah Tugas</span>
                            </span>
                            <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-amber-400/30">KETUA</span>
                        </a>
                    @endif

                    @if($isSetiausaha)
                        <a href="{{ route('setiausaha.index') }}" @if(request()->routeIs('setiausaha.*')) aria-current="page" @endif
                           class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('setiausaha.*') ? 'bg-teal-600 text-white' : 'text-teal-200 bg-teal-900/40 hover:bg-teal-800/60' }}">
                            <span class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Setiausaha</span>
                            </span>
                            <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-teal-500/30">AJK</span>
                        </a>
                    @endif

                    @if($isBendahari)
                        <a href="{{ route('finance.index') }}" @if(request()->routeIs('finance.*')) aria-current="page" @endif
                           class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('finance.*') ? 'bg-emerald-600 text-white' : 'text-emerald-200 bg-emerald-900/40 hover:bg-emerald-800/60' }}">
                            <span class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <span>Kewangan</span>
                            </span>
                            <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-emerald-500/30">AJK</span>
                        </a>
                    @endif

                    <a href="{{ route('tickets.index') }}" @if(request()->routeIs('tickets.*')) aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('tickets.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>{{ $navUser->isSuperadmin() ? 'Pantau Kerosakan' : 'Lapor Kerosakan' }}</span>
                    </a>

                    <a href="{{ route('profile.show') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('profile.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span>{{ $navUser->isSuperadmin() ? 'Profil Saya' : 'Profil & Keluarga' }}</span>
                    </a>

                    @if($navUser->isSuperadmin())
                        <div class="pt-4 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Pengurusan</div>
                        <a href="{{ route('blocks.index') }}" @if(request()->routeIs('blocks.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('blocks.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                            <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <span>Blok A–J &amp; Penghuni</span>
                        </a>
                        <a href="{{ route('superadmin.rkats.index') }}" @if(request()->routeIs('superadmin.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('superadmin.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                            <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                            <span>Urus RKAT (Superadmin)</span>
                        </a>
                        <a href="{{ route('security.logs.index') }}" @if(request()->routeIs('security.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('security.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                            <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <span>Log Keselamatan</span>
                        </a>
                    @endif
                @endif
            @else
                <div class="mx-1 mb-2 rounded-xl bg-amber-500/15 border border-amber-400/30 px-3 py-2.5 text-xs text-amber-200 leading-snug">
                    Akses dikunci sehingga gambar selfie terkini disimpan.
                </div>
                <a href="{{ route('profile.show') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('profile.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                    <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>Profil Saya</span>
                </a>
            @endif
        </nav>

        <div class="p-4 border-t border-slate-800">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full touch-target flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-sm text-slate-200 transition cursor-pointer">
                    Log Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Content Area --}}
    <div class="flex-1 md:pl-64 flex flex-col min-h-dvh">
        {{-- Mobile Top Bar --}}
        <header class="mobile-top-bar sticky top-0 z-30 bg-white border-b border-slate-200 pb-3 flex items-center justify-between gap-3 md:px-8 md:py-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <img src="/icons/logo-rkat.png" alt="Logo RKAT" class="w-8 h-8 object-contain md:hidden shrink-0">
                <div class="min-w-0">
                    <h1 class="text-base md:text-lg font-bold text-slate-900 truncate">@yield('page_title', 'Desa Setia Wira')</h1>
                    <p class="text-xs text-slate-500 truncate">{{ $navUser->name }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="md:hidden shrink-0">
                @csrf
                <button type="submit" class="touch-target px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-100 cursor-pointer">
                    Keluar
                </button>
            </form>
        </header>

        {{-- Alerts --}}
        <main class="flex-1 px-4 py-5 md:px-8 md:py-6 {{ $isPhotoLocked ? 'pb-8' : 'pb-24' }} md:pb-8 max-w-6xl w-full mx-auto">
            @if(session('success'))
                <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    {{-- Mobile Bottom Navigation Bar (hidden when photo renewal is required) --}}
    @if(!$isPhotoLocked)
    <nav aria-label="Menu Mudah Alih" class="mobile-bottom-nav md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-slate-200 shadow-[0_-4px_20px_rgba(15,23,42,0.06)]">
        @if($isManageMode)
            <div class="grid grid-cols-4 gap-1 pt-1.5">
                <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif
                   class="touch-target flex flex-col items-center justify-center rounded-xl py-1 text-[11px] font-medium {{ request()->routeIs('dashboard') ? 'text-teal-700 bg-teal-50/80 font-semibold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('manager.houses') }}" @if(request()->routeIs('manager.houses')) aria-current="page" @endif
                   class="touch-target flex flex-col items-center justify-center rounded-xl py-1 text-[11px] font-medium {{ request()->routeIs('manager.houses') ? 'text-teal-700 bg-teal-50/80 font-semibold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>Rumah</span>
                </a>

                <a href="{{ route('manager.residents') }}" @if(request()->routeIs('manager.residents')) aria-current="page" @endif
                   class="touch-target flex flex-col items-center justify-center rounded-xl py-1 text-[11px] font-medium {{ request()->routeIs('manager.residents') ? 'text-teal-700 bg-teal-50/80 font-semibold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Penghuni</span>
                </a>

                <a href="{{ route('profile.show') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif
                   class="touch-target flex flex-col items-center justify-center rounded-xl py-1 text-[11px] font-medium {{ request()->routeIs('profile.*') ? 'text-teal-700 bg-teal-50/80 font-semibold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>Profil</span>
                </a>
            </div>
        @else
            <div class="grid {{ ($navUser->isStaff() || $centerAjkRole !== null) ? 'grid-cols-5' : 'grid-cols-4' }} gap-1 pt-1.5 items-end">
                <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif
                   class="touch-target flex flex-col items-center justify-center rounded-xl py-1 text-[11px] font-medium {{ request()->routeIs('dashboard') ? 'text-teal-700 bg-teal-50/80 font-semibold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>Utama</span>
                </a>

                <a href="{{ route('polls.index') }}" @if(request()->routeIs('polls.*')) aria-current="page" @endif
                   class="touch-target flex flex-col items-center justify-center rounded-xl py-1 text-[11px] font-medium {{ request()->routeIs('polls.*') ? 'text-teal-700 bg-teal-50/80 font-semibold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Undian</span>
                </a>

                @if($centerAjkRole === 'ketua')
                    <a href="{{ route('handover.index') }}" @if(request()->routeIs('handover.*')) aria-current="page" @endif
                       class="touch-target -mt-3 flex flex-col items-center justify-center text-[11px] font-bold text-amber-800">
                        <span class="w-11 h-11 rounded-2xl flex items-center justify-center shadow-md border-2 border-white mb-0.5 transition {{ request()->routeIs('handover.*') ? 'bg-amber-600 text-white' : 'bg-amber-500 text-slate-950' }}">
                            <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        </span>
                        <span class="leading-none">Serah</span>
                    </a>
                @elseif($centerAjkRole === 'bendahari')
                    <a href="{{ route('finance.index') }}" @if(request()->routeIs('finance.*')) aria-current="page" @endif
                       class="touch-target -mt-3 flex flex-col items-center justify-center text-[11px] font-bold {{ request()->routeIs('finance.*') ? 'text-emerald-800' : 'text-emerald-700' }}">
                        <span class="w-11 h-11 rounded-2xl flex items-center justify-center shadow-md border-2 border-white mb-0.5 transition {{ request()->routeIs('finance.*') ? 'bg-emerald-700 text-white' : 'bg-teal-700 text-white' }}">
                            <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </span>
                        <span class="leading-none">Kewangan</span>
                    </a>
                @elseif($centerAjkRole === 'setiausaha')
                    <a href="{{ route('setiausaha.index') }}" @if(request()->routeIs('setiausaha.*')) aria-current="page" @endif
                       class="touch-target -mt-3 flex flex-col items-center justify-center text-[11px] font-bold text-teal-800">
                        <span class="w-11 h-11 rounded-2xl flex items-center justify-center shadow-md border-2 border-white mb-0.5 transition {{ request()->routeIs('setiausaha.*') ? 'bg-teal-800 text-white' : 'bg-teal-700 text-white' }}">
                            <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </span>
                        <span class="leading-none">Setiausaha</span>
                    </a>
                @endif

                <a href="{{ route('tickets.index') }}" @if(request()->routeIs('tickets.*')) aria-current="page" @endif
                   class="touch-target flex flex-col items-center justify-center rounded-xl py-1 text-[11px] font-medium {{ request()->routeIs('tickets.*') ? 'text-teal-700 bg-teal-50/80 font-semibold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Kerosakan</span>
                </a>

                <a href="{{ route('profile.show') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif
                   class="touch-target flex flex-col items-center justify-center rounded-xl py-1 text-[11px] font-medium {{ request()->routeIs('profile.*') ? 'text-teal-700 bg-teal-50/80 font-semibold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>Profil</span>
                </a>

                @if($navUser->isStaff() && $centerAjkRole === null)
                    <a href="{{ $navUser->isSuperadmin() ? route('superadmin.rkats.index') : route('blocks.index') }}"
                       @if(request()->routeIs('blocks.*') || request()->routeIs('superadmin.*')) aria-current="page" @endif
                       class="touch-target flex flex-col items-center justify-center rounded-xl py-1 text-[11px] font-medium {{ (request()->routeIs('blocks.*') || request()->routeIs('superadmin.*')) ? 'text-teal-700 bg-teal-50/80 font-semibold' : 'text-slate-500' }}">
                        <svg class="w-5 h-5 mb-0.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span>{{ $navUser->isSuperadmin() ? 'RKAT' : 'Blok' }}</span>
                    </a>
                @endif
            </div>
        @endif
    </nav>
    @endif
</div>
@else
    @yield('content')
@endauth

{{-- Global Image Lightbox Popup (tap avatar to zoom) --}}
<dialog id="image-lightbox-modal" aria-label="Paparan Gambar Besar"
        class="p-0 bg-transparent border-0 max-w-md w-[92vw] m-auto backdrop:bg-slate-950/85 backdrop:backdrop-blur-xs overflow-visible">
    <div class="relative flex flex-col items-center gap-3">
        <button type="button" onclick="closeImageLightbox()" aria-label="Tutup gambar"
                class="touch-target absolute -top-2 -right-2 z-10 w-10 h-10 rounded-full bg-slate-900/90 hover:bg-slate-800 text-white border border-white/25 flex items-center justify-center shadow-lg cursor-pointer">
            ✕
        </button>

        <img id="lightbox-img" src="" alt=""
             class="w-full max-h-[70dvh] rounded-2xl object-contain bg-slate-900 shadow-2xl border border-white/15">

        <div id="lightbox-caption" class="w-full rounded-2xl bg-slate-900/90 border border-white/15 px-4 py-3 text-center text-white shadow-xl">
            <div id="lightbox-title" class="text-sm font-bold leading-snug"></div>
            <div id="lightbox-subtitle" class="text-xs text-teal-200 mt-0.5 hidden"></div>
        </div>
    </div>
</dialog>

{{-- PWA Install Popup (only shown when not installed and not dismissed) --}}
<div id="pwa-install-popup" role="dialog" aria-label="Pasang Aplikasi" class="hidden fixed bottom-20 md:bottom-6 right-4 left-4 md:left-auto md:w-88 z-50 bg-slate-900 text-white rounded-2xl shadow-2xl border border-slate-700 p-4">
    <div class="flex items-start gap-3">
        <img src="/icons/logo-rkat.png" alt="Logo RKAT" class="w-10 h-10 object-contain shrink-0">
        <div class="flex-1 min-w-0">
            <div class="font-bold text-sm">Pasang Aplikasi Desa Setia Wira</div>
            <p class="text-xs text-slate-300 mt-0.5">Akses lebih pantas terus dari skrin utama telefon anda.</p>
            <div class="mt-3 flex items-center gap-2">
                <button id="pwa-install-confirm" type="button" class="touch-target px-3.5 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-500 text-white text-xs font-semibold cursor-pointer">
                    Pasang Sekarang
                </button>
                <button id="pwa-install-dismiss" type="button" class="touch-target px-3 py-1.5 rounded-lg text-slate-300 hover:text-white text-xs cursor-pointer">
                    Nanti
                </button>
            </div>
        </div>
        <button id="pwa-install-close" type="button" aria-label="Tutup" class="touch-target -mt-1 -mr-1 w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 cursor-pointer">
            ✕
        </button>
    </div>
</div>

<script>
function openImageLightbox(src, title, subtitle) {
    const modal = document.getElementById('image-lightbox-modal');
    const img = document.getElementById('lightbox-img');
    const caption = document.getElementById('lightbox-caption');
    const titleEl = document.getElementById('lightbox-title');
    const subtitleEl = document.getElementById('lightbox-subtitle');
    if (!modal || !img) return;

    img.src = src;
    img.alt = title || 'Gambar profil';
    titleEl.textContent = title || '';
    if (subtitle) {
        subtitleEl.textContent = subtitle;
        subtitleEl.classList.remove('hidden');
    } else {
        subtitleEl.textContent = '';
        subtitleEl.classList.add('hidden');
    }
    caption.classList.toggle('hidden', !title && !subtitle);

    if (!modal.open) modal.showModal();
}

function closeImageLightbox() {
    const modal = document.getElementById('image-lightbox-modal');
    if (modal && modal.open) modal.close();
}

document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-lightbox-src]');
    if (trigger) {
        e.preventDefault();
        e.stopPropagation();
        openImageLightbox(
            trigger.dataset.lightboxSrc,
            trigger.dataset.lightboxTitle || '',
            trigger.dataset.lightboxSubtitle || ''
        );
        return;
    }

    const modal = document.getElementById('image-lightbox-modal');
    if (modal && modal.open && e.target === modal) {
        closeImageLightbox();
    }
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

(function () {
    const popup = document.getElementById('pwa-install-popup');
    const confirmBtn = document.getElementById('pwa-install-confirm');
    const dismissBtn = document.getElementById('pwa-install-dismiss');
    const closeBtn = document.getElementById('pwa-install-close');
    const DISMISS_KEY = 'dsw_pwa_dismissed';

    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    if (isStandalone || localStorage.getItem(DISMISS_KEY) === '1' || !popup) {
        return;
    }

    let deferredPrompt = null;

    function hidePopup(persist) {
        popup.classList.add('hidden');
        if (persist) {
            localStorage.setItem(DISMISS_KEY, '1');
        }
    }

    dismissBtn?.addEventListener('click', () => hidePopup(true));
    closeBtn?.addEventListener('click', () => hidePopup(true));

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        popup.classList.remove('hidden');

        confirmBtn?.addEventListener('click', async () => {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
            hidePopup(false);
        }, { once: true });
    });

    window.addEventListener('appinstalled', () => {
        hidePopup(false);
    });
})();
</script>
</body>
</html>
