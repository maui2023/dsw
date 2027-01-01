@extends('layouts.app')
@section('title', 'Sahkan OTP — Rumah Keluarga Angkatan Tentera (RKAT)')

@section('content')
<div class="safe-area-auth min-h-dvh bg-gradient-to-br from-slate-900 via-teal-950 to-slate-900 flex flex-col justify-center px-4">
    <div class="text-center mb-5">
        <img src="/icons/logo-rkat.png" alt="Logo Rumah Keluarga Angkatan Tentera (RKAT)"
             class="w-20 h-20 mx-auto mb-2 object-contain drop-shadow-lg">
        <div class="text-lg font-bold text-white leading-tight">Rumah Keluarga Angkatan Tentera (RKAT)</div>
    </div>
    <div class="max-w-md w-full mx-auto bg-white rounded-2xl shadow-xl p-6 border border-slate-200">
        <div class="mb-5">
            <a href="{{ route('login') }}" class="text-xs font-medium text-teal-700 hover:underline">&larr; {{ ($loginType ?? 'resident') === 'staff' ? 'Tukar No. Telefon' : 'Tukar No. Rumah' }}</a>
            <h1 class="text-xl font-bold text-slate-900 mt-2">Pengesahan OTP WhatsApp</h1>
            <p class="text-sm text-slate-600 mt-1">
                {{ $rkatName }} &bull; {{ ($loginType ?? 'resident') === 'staff' ? 'Akaun' : 'Unit' }} <strong>{{ $unitCode }}</strong>
            </p>
        </div>

        @if($demoCode)
            <div class="mb-4 rounded-xl bg-amber-50 border border-amber-300 px-4 py-3 text-sm text-amber-900">
                <strong>Mod Demo Local:</strong> Kod OTP anda ialah
                <span class="font-mono font-bold text-base tracking-widest">{{ $demoCode }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.otp.verify') }}" class="space-y-4">
            @csrf
            <div>
                <label for="otp-input" class="block text-sm font-medium text-slate-700 mb-1">Kod Pengesahan 6-Digit</label>
                <p id="otp-format-hint" class="text-xs text-slate-500 mb-2">
                    Masukkan kod 6-digit yang dihantar ke WhatsApp <strong>{{ $maskedPhone }}</strong>.
                </p>
                <input
                    type="text"
                    id="otp-input"
                    name="code"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    pattern="\d{6}"
                    maxlength="6"
                    aria-describedby="otp-format-hint"
                    autofocus
                    required
                    placeholder="••••••"
                    class="w-full min-h-[52px] rounded-xl border border-slate-300 px-4 py-3 text-center font-mono text-xl tracking-[0.35em] focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 outline-none"
                >
            </div>

            <button type="submit" class="w-full touch-target rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-semibold py-3 px-4 transition cursor-pointer">
                Sahkan &amp; Log Masuk
            </button>
        </form>
    </div>
</div>
@endsection
