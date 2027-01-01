@extends('layouts.app')
@section('title', 'Log Masuk — Rumah Keluarga Angkatan Tentera (RKAT)')

@section('content')
<div class="safe-area-auth min-h-dvh bg-gradient-to-br from-slate-900 via-teal-950 to-slate-900 flex flex-col justify-center px-4">
    <div class="max-w-md w-full mx-auto">
        <div class="text-center mb-6">
            <img src="/icons/logo-rkat.png" alt="Logo Rumah Keluarga Angkatan Tentera (RKAT)"
                 class="w-24 h-24 mx-auto mb-3 object-contain drop-shadow-lg">
            <h1 class="text-2xl font-bold text-white leading-tight">Rumah Keluarga Angkatan Tentera (RKAT)</h1>
            <p class="text-sm text-teal-200/80 mt-1">Portal Penghuni, AJK &amp; Pengurusan Blok</p>
        </div>

        <div class="bg-white rounded-2xl shadow-xl overflow-hidden border border-slate-200/60">
            {{-- Tab Switcher --}}
            <div class="grid grid-cols-2 border-b border-slate-200 bg-slate-50">
                <button type="button" id="tab-resident" onclick="switchLoginTab('resident')"
                    class="touch-target py-3.5 text-sm font-semibold border-b-2 border-teal-600 text-teal-700 bg-white cursor-pointer">
                    Penghuni (OTP)
                </button>
                <button type="button" id="tab-staff" onclick="switchLoginTab('staff')"
                    class="touch-target py-3.5 text-sm font-semibold border-b-2 border-transparent text-slate-500 hover:text-slate-800 cursor-pointer">
                    Pengurus / Admin
                </button>
            </div>

            <div class="p-6">
                @if($errors->any())
                    <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                        {{ $errors->first() }}
                    </div>
                @endif

                {{-- Resident OTP Login --}}
                <form id="panel-resident" method="POST" action="{{ route('login.otp.request') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="rkat_id" class="block text-sm font-medium text-slate-700 mb-1">Kawasan RKAT</label>
                        <select id="rkat_id" name="rkat_id" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2.5 text-base bg-white focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 outline-none">
                            @foreach($rkats as $rkat)
                                <option value="{{ $rkat->id }}" @selected(old('rkat_id') == $rkat->id)>{{ $rkat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="unit_code" class="block text-sm font-medium text-slate-700 mb-1">No. Rumah / Unit</label>
                        <p id="unit-hint" class="text-xs text-slate-500 mb-1.5">Contoh: <strong>J-1-1</strong> atau <strong>J-10-6</strong> (Fokus Blok J)</p>
                        <input id="unit_code" name="unit_code" type="text" value="{{ old('unit_code') }}" required
                               placeholder="J-10-6" aria-describedby="unit-hint" autocomplete="off"
                               class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-3 text-base uppercase tracking-wider font-semibold focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 outline-none">
                    </div>

                    <button type="submit" class="w-full touch-target rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-semibold py-3 px-4 transition shadow-sm cursor-pointer">
                        Hantar OTP ke WhatsApp
                    </button>

                    <p class="text-xs text-center text-slate-500">
                        Kod OTP 6-digit akan dihantar ke nombor WhatsApp berdaftar melalui <strong>wasapla.org</strong>.
                    </p>
                </form>

                {{-- Staff Password Login --}}
                <form id="panel-staff" method="POST" action="{{ route('login.staff') }}" class="space-y-4 hidden">
                    @csrf
                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Emel</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                               placeholder="admin@dsw.test"
                               class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 outline-none">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Kata Laluan</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password"
                               class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 outline-none">
                    </div>

                    <button type="submit" class="w-full touch-target rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold py-3 px-4 transition cursor-pointer">
                        Log Masuk Pengurusan
                    </button>

                    @if(config('app.debug'))
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs text-slate-600 space-y-1">
                            <div class="font-semibold text-slate-800">Akaun Demo (Local):</div>
                            <div>Superadmin: <code>superadmin@dsw.test</code> / <code>password</code></div>
                            <div>Admin: <code>admin@dsw.test</code> / <code>password</code></div>
                            <div>Pengurus Blok J: <code>pengurus.j@dsw.test</code> / <code>password</code></div>
                        </div>
                    @endif
                </form>
            </div>
        </div>

        <p class="text-center text-xs text-slate-400 mt-5">
            Boleh dipasang sebagai Aplikasi (PWA) di telefon Android &amp; iOS.
        </p>
    </div>
</div>

<script>
function switchLoginTab(tab) {
    const resPanel = document.getElementById('panel-resident');
    const staffPanel = document.getElementById('panel-staff');
    const resBtn = document.getElementById('tab-resident');
    const staffBtn = document.getElementById('tab-staff');

    if (tab === 'staff') {
        resPanel.classList.add('hidden');
        staffPanel.classList.remove('hidden');
        staffBtn.classList.add('border-teal-600', 'text-teal-700', 'bg-white');
        staffBtn.classList.remove('border-transparent', 'text-slate-500');
        resBtn.classList.remove('border-teal-600', 'text-teal-700', 'bg-white');
        resBtn.classList.add('border-transparent', 'text-slate-500');
    } else {
        staffPanel.classList.add('hidden');
        resPanel.classList.remove('hidden');
        resBtn.classList.add('border-teal-600', 'text-teal-700', 'bg-white');
        resBtn.classList.remove('border-transparent', 'text-slate-500');
        staffBtn.classList.remove('border-teal-600', 'text-teal-700', 'bg-white');
        staffBtn.classList.add('border-transparent', 'text-slate-500');
    }
}
@if($errors->has('email'))
    switchLoginTab('staff');
@endif
</script>
@endsection
