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
    <link rel="icon" type="image/svg+xml" href="/icons/icon.svg">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>@yield('title', 'RKAT Desa Setia Wira')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased min-h-dvh">
@auth
<div class="min-h-dvh flex flex-col md:flex-row">
    {{-- Desktop Sidebar --}}
    <aside class="hidden md:flex md:w-64 md:flex-col md:fixed md:inset-y-0 bg-slate-900 text-slate-100">
        <div class="px-5 py-5 border-b border-slate-800 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-teal-600 flex items-center justify-center font-bold text-white shrink-0">
                DSW
            </div>
            <div class="min-w-0">
                <div class="font-semibold text-sm truncate">{{ auth()->user()->rkat?->name ?? 'Desa Setia Wira' }}</div>
                <div class="text-xs text-slate-400 uppercase tracking-wider">{{ auth()->user()->role }}</div>
            </div>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1" aria-label="Navigasi Utama">
            <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>{{ auth()->user()->isSuperadmin() ? 'Analitik Global' : 'Utama' }}</span>
            </a>

            <a href="{{ route('polls.index') }}" @if(request()->routeIs('polls.*')) aria-current="page" @endif
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('polls.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Undian</span>
            </a>

            <a href="{{ route('tickets.index') }}" @if(request()->routeIs('tickets.*')) aria-current="page" @endif
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('tickets.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>{{ auth()->user()->isSuperadmin() ? 'Pantau Kerosakan' : 'Lapor Kerosakan' }}</span>
            </a>

            <a href="{{ route('profile.show') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('profile.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span>{{ auth()->user()->isSuperadmin() ? 'Profil Saya' : 'Profil & Keluarga' }}</span>
            </a>

            @if(auth()->user()->isStaff())
                <div class="pt-4 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Pengurusan</div>
                <a href="{{ route('blocks.index') }}" @if(request()->routeIs('blocks.*')) aria-current="page" @endif
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('blocks.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                    <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span>Blok A–J &amp; Penghuni</span>
                </a>
            @endif

            @if(auth()->user()->isSuperadmin())
                <a href="{{ route('superadmin.rkats.index') }}" @if(request()->routeIs('superadmin.*')) aria-current="page" @endif
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('superadmin.*') ? 'bg-teal-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                    <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                    <span>Urus RKAT (Superadmin)</span>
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
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200 px-4 py-3 flex items-center justify-between md:px-8">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-teal-700 text-white flex items-center justify-center font-bold text-xs md:hidden shrink-0">DSW</div>
                <div class="min-w-0">
                    <h1 class="text-base md:text-lg font-bold text-slate-900 truncate">@yield('page_title', 'Desa Setia Wira')</h1>
                    <p class="text-xs text-slate-500 truncate">{{ auth()->user()->name }}</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @if(in_array(auth()->user()->role, ['admin', 'manager'], true))
                    @php $activeMode = session('view_mode', 'manage'); @endphp
                    <form method="POST" action="{{ route('mode.switch') }}" class="inline-flex rounded-xl bg-slate-100 p-0.5 border border-slate-200">
                        @csrf
                        <button type="submit" name="mode" value="manage"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition cursor-pointer {{ $activeMode === 'manage' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                            {{ auth()->user()->role === 'admin' ? 'Admin' : 'Pengurus' }}
                        </button>
                        <button type="submit" name="mode" value="resident"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition cursor-pointer {{ $activeMode === 'resident' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                            Penghuni
                        </button>
                    </form>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="md:hidden">
                    @csrf
                    <button type="submit" class="touch-target px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-100 cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        {{-- Alerts --}}
        <main class="flex-1 px-4 py-5 md:px-8 md:py-6 pb-24 md:pb-8 max-w-6xl w-full mx-auto">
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

    {{-- Mobile Bottom Navigation Bar --}}
    <nav aria-label="Menu Mudah Alih" class="mobile-bottom-nav md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-slate-200 shadow-[0_-4px_20px_rgba(15,23,42,0.06)]">
        <div class="grid {{ auth()->user()->isStaff() ? 'grid-cols-5' : 'grid-cols-4' }} gap-1 pt-1.5">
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

            @if(auth()->user()->isStaff())
                <a href="{{ auth()->user()->isSuperadmin() ? route('superadmin.rkats.index') : route('blocks.index') }}"
                   @if(request()->routeIs('blocks.*') || request()->routeIs('superadmin.*')) aria-current="page" @endif
                   class="touch-target flex flex-col items-center justify-center rounded-xl py-1 text-[11px] font-medium {{ (request()->routeIs('blocks.*') || request()->routeIs('superadmin.*')) ? 'text-teal-700 bg-teal-50/80 font-semibold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span>{{ auth()->user()->isSuperadmin() ? 'RKAT' : 'Blok' }}</span>
                </a>
            @endif
        </div>
    </nav>
</div>
@else
    @yield('content')
@endauth

{{-- PWA Install Popup (only shown when not installed and not dismissed) --}}
<div id="pwa-install-popup" role="dialog" aria-label="Pasang Aplikasi" class="hidden fixed bottom-20 md:bottom-6 right-4 left-4 md:left-auto md:w-88 z-50 bg-slate-900 text-white rounded-2xl shadow-2xl border border-slate-700 p-4">
    <div class="flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-teal-600 flex items-center justify-center font-bold text-sm shrink-0">DSW</div>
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
