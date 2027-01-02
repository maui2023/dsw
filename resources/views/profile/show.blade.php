@extends('layouts.app')
@section('title', $ownPhotoExpired ? 'Wajib Gambar Selfie — RKAT' : 'Profil & Keluarga — RKAT Desa Setia Wira')
@section('page_title', $ownPhotoExpired ? 'Wajib Gambar Profil' : ($user->isSuperadmin() ? 'Profil Saya' : 'Profil & Ahli Keluarga'))

@section('content')
<div class="space-y-6">
    @if($ownPhotoExpired)
        {{-- Mod Wajib Selfie / Gambar Profil Sahaja (tiada borang lain) --}}
        <section class="max-w-md mx-auto bg-white rounded-2xl border border-amber-300 p-6 shadow-sm space-y-5 text-center">
            <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-left text-xs text-amber-950 space-y-1">
                <div class="font-bold text-sm">
                    {{ $user->avatar_path ? 'Gambar Profil Telah Tamat Tempoh (6 Bulan)' : 'Gambar Selfie Profil Diperlukan' }}
                </div>
                <p>
                    Semua pengguna (<strong>Superadmin, Admin, Pengurus &amp; Penghuni</strong>) wajib mempunyai gambar profil terkini sebelum dapat menggunakan fungsi sistem.
                </p>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <div class="flex flex-col items-center gap-3">
                    <label for="selfie-avatar-input" class="relative group cursor-pointer" title="Ketik untuk ambil selfie">
                        @if($user->avatar_path)
                            <img id="selfie-avatar-preview" src="{{ asset('storage/' . $user->avatar_path) }}" alt="Foto profil"
                                 class="w-32 h-32 rounded-full object-cover border-4 border-amber-400 shadow-sm">
                        @else
                            <div id="selfie-avatar-placeholder"
                                 class="w-32 h-32 rounded-full bg-teal-50 text-teal-800 font-bold text-4xl flex items-center justify-center border-4 border-dashed border-amber-400">
                                {{ mb_substr($user->name, 0, 1) }}
                            </div>
                            <img id="selfie-avatar-preview" src="" alt="Pratonton selfie"
                                 class="hidden w-32 h-32 rounded-full object-cover border-4 border-emerald-500 shadow-sm">
                        @endif
                        <span class="absolute bottom-1 right-1 w-9 h-9 rounded-full bg-slate-900 text-white flex items-center justify-center border-2 border-white shadow-md group-hover:bg-teal-700 transition">
                            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </span>
                    </label>

                    <div>
                        <div class="text-base font-bold text-slate-900">{{ $user->name }}</div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $user->role }}</div>
                    </div>
                </div>

                <input id="selfie-avatar-input" name="avatar" type="file" accept="image/*" required class="hidden"
                       onchange="onSelfieSelected(this)">

                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button" onclick="openSelfiePicker(true)"
                            class="touch-target inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-semibold cursor-pointer transition">
                        <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Ambil Selfie</span>
                    </button>
                    <button type="button" onclick="openSelfiePicker(false)"
                            class="touch-target inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs sm:text-sm font-semibold cursor-pointer transition">
                        <span>Pilih Gambar</span>
                    </button>
                </div>

                <p id="selfie-status-text" class="text-xs text-slate-500">
                    Ambil selfie menggunakan kamera depan atau pilih gambar yang jelas (<strong>seorang sahaja</strong> — bukan berdua, objek atau gelap).
                </p>

                {{-- PDPA Consent Checkbox --}}
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-left space-y-2">
                    <label class="flex items-start gap-2.5 cursor-pointer select-none">
                        <input id="pdpa-consent-checkbox" name="pdpa_consent" type="checkbox" value="1" required
                               onchange="updateSelfieSubmitState()"
                               class="mt-0.5 w-4 h-4 rounded border-slate-300 text-teal-700 accent-teal-700 shrink-0">
                        <span class="text-xs text-slate-700 leading-relaxed">
                            Saya faham dan bersetuju dengan <strong>Notis Perlindungan Data Peribadi (PDPA)</strong> bahawa gambar dan maklumat peribadi saya digunakan untuk tujuan pengurusan komuniti, keselamatan, pengundian, dan penyelenggaraan di portal RKAT ini.
                        </span>
                    </label>
                    <details class="text-[11px] text-slate-500 pl-6">
                        <summary class="font-semibold text-teal-700 cursor-pointer hover:underline">Lihat ringkasan notis PDPA</summary>
                        <ul class="mt-1.5 list-disc list-inside space-y-1">
                            <li>Data &amp; gambar digunakan hanya untuk operasi dalaman RKAT dan tidak dijual kepada pihak ketiga.</li>
                            <li>Akses maklumat sensitif dihadkan mengikut peranan (Penghuni, AJK, Pengurus, Admin &amp; Superadmin).</li>
                            <li>Gambar profil diperbaharui setiap 6 bulan bagi memastikan rekod penghuni sentiasa tepat dan terkini.</li>
                        </ul>
                    </details>
                </div>

                <button id="selfie-submit-btn" type="submit" disabled
                        class="w-full touch-target px-5 py-3 rounded-xl bg-teal-700 hover:bg-teal-800 disabled:bg-slate-300 disabled:text-slate-500 text-white font-bold text-sm transition cursor-pointer disabled:cursor-not-allowed">
                    Simpan Gambar &amp; Masuk Sistem
                </button>
            </form>
        </section>

        <script>
        let hasSelectedSelfie = false;

        function updateSelfieSubmitState() {
            const btn = document.getElementById('selfie-submit-btn');
            const pdpa = document.getElementById('pdpa-consent-checkbox');
            const ready = hasSelectedSelfie && Boolean(pdpa?.checked);
            if (btn) btn.disabled = !ready;

            const status = document.getElementById('selfie-status-text');
            if (!status) return;
            if (hasSelectedSelfie && !pdpa?.checked) {
                status.textContent = 'Gambar dipilih. Sila tandakan pengesahan PDPA di bawah.';
                status.classList.remove('text-slate-500', 'text-emerald-700');
                status.classList.add('text-amber-700', 'font-semibold');
            } else if (ready) {
                status.textContent = 'Sedia! Ketik Simpan Gambar & Masuk Sistem.';
                status.classList.remove('text-slate-500', 'text-amber-700');
                status.classList.add('text-emerald-700', 'font-semibold');
            }
        }

        function openSelfiePicker(useCamera) {
            const input = document.getElementById('selfie-avatar-input');
            if (!input) return;
            if (useCamera) {
                input.setAttribute('capture', 'user');
            } else {
                input.removeAttribute('capture');
            }
            input.click();
        }

        function onSelfieSelected(input) {
            const file = input.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                const img = document.getElementById('selfie-avatar-preview');
                const placeholder = document.getElementById('selfie-avatar-placeholder');
                if (img) {
                    img.src = e.target.result;
                    img.classList.remove('hidden', 'border-amber-400');
                    img.classList.add('border-emerald-500');
                }
                if (placeholder) placeholder.classList.add('hidden');
            };
            reader.readAsDataURL(file);

            hasSelectedSelfie = true;
            updateSelfieSubmitState();
        }
        </script>
    @else
    @if(session('photo_renewal_required') || $user->needsPhotoRenewal())
        <div class="rounded-2xl bg-amber-50 border border-amber-300 px-4 py-3.5 text-sm text-amber-950 flex items-start gap-3">
            <span class="text-lg leading-none" aria-hidden="true">!</span>
            <div>
                <div class="font-bold">Pembaharuan Gambar Ahli Keluarga 6 Bulan Diperlukan</div>
                <p class="text-xs mt-0.5">
                    {{ session('photo_renewal_required') ?? 'Sila kemas kini gambar ahli keluarga yang belum dimuat naik atau telah melebihi 6 bulan untuk terus menggunakan fungsi sistem.' }}
                </p>
            </div>
        </div>
    @endif

    {{-- Mode Switcher (Moved from Header into Profile) --}}
    @if($isStaffSwitcher)
        @php
            $staffRoleLabel = $user->role === 'admin' ? 'Admin' : 'Pengurus';
            $hasResidentLink = $residentContext !== null;
            $isOtherRkat = $hasResidentLink && $residentContext['rkat'] && (int) $residentContext['rkat']->id !== (int) $user->rkat_id;
        @endphp
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Mod Paparan Akaun</h3>
                    <p class="text-xs text-slate-500">
                        Tukar antara mod pengurusan ({{ $user->rkat?->name ?? 'RKAT' }}) dan mod penghuni.
                    </p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-teal-50 text-teal-800 border border-teal-200">
                    Aktif: {{ $activeMode === 'manage' ? $staffRoleLabel : 'Penghuni' }}
                </span>
            </div>

            <form method="POST" action="{{ route('mode.switch') }}" class="grid grid-cols-2 gap-2.5">
                @csrf
                <button type="submit" name="mode" value="manage"
                        class="touch-target px-3 py-2.5 rounded-xl text-xs sm:text-sm font-semibold border transition cursor-pointer {{ $activeMode === 'manage' ? 'bg-teal-700 border-teal-700 text-white shadow-xs' : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50' }}">
                    Mod {{ $staffRoleLabel }}
                </button>

                @if($hasResidentLink)
                    <button type="submit" name="mode" value="resident"
                            class="touch-target px-3 py-2.5 rounded-xl text-xs sm:text-sm font-semibold border transition cursor-pointer {{ $activeMode === 'resident' ? 'bg-teal-700 border-teal-700 text-white shadow-xs' : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50' }}">
                        {{ $isOtherRkat ? 'Penghuni (' . $residentContext['rkat']->name . ')' : 'Mod Penghuni' }}
                    </button>
                @else
                    <button type="button" disabled
                            class="touch-target px-3 py-2.5 rounded-xl text-xs sm:text-sm font-semibold border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed">
                        Mod Penghuni
                    </button>
                @endif
            </form>

            @if($hasResidentLink)
                <p class="text-[11px] text-slate-500">
                    @if($isOtherRkat)
                        Akaun ini dipautkan ke unit <strong>{{ $residentContext['unit']->unit_code }}</strong> di <strong>{{ $residentContext['rkat']->name }}</strong>. Menekan butang akan terus membawa anda ke RKAT tersebut.
                    @else
                        Akaun ini dipautkan ke unit <strong>{{ $residentContext['unit']->unit_code }}</strong> ({{ $residentContext['block']->name }}).
                    @endif
                </p>
            @else
                <p class="text-[11px] text-slate-500">
                    Mod Penghuni tidak aktif kerana tiada unit penghuni dipautkan dengan nombor telefon akaun ini dalam mana-mana RKAT.
                </p>
            @endif
        </section>
    @elseif($returnStaffAccount)
        <section class="bg-teal-50/70 rounded-2xl border border-teal-200 p-4 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-teal-950">Anda Sedang Dalam Mod Penghuni</h3>
                <p class="text-xs text-teal-800">
                    Kembali ke mod {{ $returnStaffAccount->role === 'admin' ? 'Admin' : 'Pengurus' }} untuk <strong>{{ $returnStaffAccount->rkat?->name ?? 'RKAT' }}</strong>.
                </p>
            </div>
            <form method="POST" action="{{ route('mode.switch') }}" class="shrink-0">
                @csrf
                <button type="submit" name="mode" value="manage"
                        class="touch-target px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs sm:text-sm font-semibold cursor-pointer">
                    Kembali ke {{ $returnStaffAccount->role === 'admin' ? 'Admin' : 'Pengurus' }}
                </button>
            </form>
        </section>
    @endif

    {{-- Profile Card --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="flex flex-wrap items-center gap-4">
                <label class="relative group cursor-pointer shrink-0" title="Ketik untuk ambil gambar atau pilih dari galeri">
                    <input name="avatar" type="file" accept="image/*" class="hidden" onchange="previewFile(this, 'avatar-preview', 'avatar-placeholder')">
                    @if($user->avatar_path)
                        <img id="avatar-preview" src="{{ asset('storage/' . $user->avatar_path) }}" alt="Foto profil" class="w-20 h-20 rounded-full object-cover border-2 {{ $user->ownPhotoExpired() ? 'border-amber-400' : 'border-emerald-500' }} group-hover:opacity-90 transition">
                    @else
                        <div id="avatar-placeholder" class="w-20 h-20 rounded-full bg-teal-100 text-teal-800 font-bold text-2xl flex items-center justify-center border-2 border-dashed border-amber-400 group-hover:bg-teal-200/70 transition">
                            {{ mb_substr($user->name, 0, 1) }}
                        </div>
                        <img id="avatar-preview" src="" alt="Pratonton foto" class="hidden w-20 h-20 rounded-full object-cover border-2 border-teal-500">
                    @endif
                    <span class="absolute bottom-0 right-0 w-7 h-7 rounded-full bg-slate-900 text-white flex items-center justify-center border-2 border-white shadow-sm group-hover:bg-teal-700 transition">
                        <svg class="w-3.5 h-3.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                </label>
                <div class="flex-1 min-w-0">
                    <h2 class="text-lg font-bold text-slate-900">{{ $user->name }}</h2>
                    <p class="text-sm text-slate-600">
                        @if($unit)
                            Unit <strong>{{ $unit->unit_code }}</strong> ({{ $block->name }})
                        @else
                            {{ strtoupper($user->role) }}
                        @endif
                        @if($user->rank_grade) &bull; {{ $user->rank_grade }} @endif
                        @if($user->military_ic_no) &bull; {{ $user->military_ic_no }} @endif
                    </p>
                    <p class="text-[11px] text-slate-500 mt-1">Ketik gambar profil untuk buka kamera atau pilih dari galeri (disemak AI: seorang sahaja &amp; wajah jelas).</p>
                    @if($user->ownPhotoExpired())
                        <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">
                            Gambar profil perlu dikemas kini
                        </span>
                    @else
                        <div class="flex flex-wrap gap-1.5 mt-1.5">
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                Sah sehingga {{ $user->photoExpiresAt()?->format('d/m/Y') }}
                            </span>
                            @if($user->pdpa_accepted_at)
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">
                                    PDPA Disahkan {{ $user->pdpa_accepted_at->timezone('Asia/Kuala_Lumpur')->format('d/m/Y') }}
                                </span>
                            @endif
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-800">
                                Log Masuk Terakhir: {{ $user->last_login_at ? $user->last_login_at->timezone('Asia/Kuala_Lumpur')->format('d/m/Y H:i') : 'Sesi semasa' }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Penuh</label>
                    @if($canEditIdentity)
                        <input name="name" type="text" value="{{ old('name', $user->name) }}" required
                               class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    @else
                        <div class="w-full touch-target flex items-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold text-slate-800">
                            {{ $user->name }}
                        </div>
                    @endif
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">No. Telefon WhatsApp</label>
                    @if($canEditIdentity)
                        <input name="phone" type="text" value="{{ old('phone', $user->phone_e164) }}" placeholder="0123456789"
                               class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    @else
                        <div class="w-full touch-target flex items-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-mono font-semibold text-slate-800">
                            {{ $user->phone_e164 ?: '-' }}
                        </div>
                    @endif
                </div>
            </div>
            @if(!$canEditIdentity)
                <p class="text-[11px] text-slate-500 -mt-2">
                    Nama dan no. telefon hanya paparan. Perubahan hanya boleh dibuat oleh <strong>Setiausaha blok</strong> atau <strong>Superadmin</strong>.
                </p>
            @endif

            @if($unit && $user->currentOccupancy)
                @php $occ = $user->currentOccupancy; @endphp
                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Maklumat Penghunian (TMR &amp; TKR)</h3>
                            <p class="text-[11px] text-slate-500">Sila pastikan Tarikh Masuk Rumah (TMR) dan Tarikh Keluar Rumah (TKR) sentiasa dikemas kini.</p>
                        </div>
                        @if($occ->tkr_date)
                            @if($occ->isTkrExpired())
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">TKR Tamat Tempoh</span>
                            @elseif($occ->isTkrThisYear())
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">TKR Tamat Tahun Ini</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">Aktif sehingga {{ $occ->tkr_date->format('d/m/Y') }}</span>
                            @endif
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">TKR Belum Diisi</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="min-w-0">
                            <label for="tmr_date" class="block text-sm font-medium text-slate-700 mb-1">TMR — Tarikh Masuk Rumah</label>
                            <input id="tmr_date" name="tmr_date" type="date"
                                   value="{{ old('tmr_date', $occ->tmr_date?->toDateString()) }}"
                                   class="block w-full min-w-0 max-w-full box-border touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                        </div>
                        <div class="min-w-0">
                            <label for="tkr_date" class="block text-sm font-medium text-slate-700 mb-1">TKR — Tarikh Keluar Rumah</label>
                            <input id="tkr_date" name="tkr_date" type="date"
                                   value="{{ old('tkr_date', $occ->tkr_date?->toDateString()) }}"
                                   class="block w-full min-w-0 max-w-full box-border touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                        </div>
                    </div>
                </div>
            @endif

            <button type="submit" class="touch-target px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-semibold text-sm cursor-pointer">
                Simpan Profil &amp; Gambar
            </button>
        </form>
    </section>

    {{-- Family Members (Hidden for Superadmin) --}}
    @if(!$user->isSuperadmin())
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Senarai Ahli Keluarga / Tanggungan</h3>
                <p class="text-xs text-slate-500">Setiap ahli keluarga juga perlu mempunyai gambar terkini (diperbaharui setiap 6 bulan).</p>
                <p class="text-[11px] text-slate-500 mt-0.5">Rekod ahli keluarga yang telah ditambah hanya boleh dipadam oleh <strong>Setiausaha blok</strong>.</p>
            </div>
            <button type="button" onclick="openAddFamilyModal()"
                    class="touch-target inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs sm:text-sm px-4 py-2 cursor-pointer shrink-0">
                + Tambah Ahli
            </button>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($familyMembers as $member)
                @php
                    $memberAge = $member->calculatedAge();
                    $canDeleteMember = $user->canDeleteFamilyMember($member);
                @endphp
                <div class="py-3.5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <form method="POST" action="{{ route('profile.family.photo', $member) }}" enctype="multipart/form-data" class="shrink-0">
                            @csrf
                            <label class="relative group block cursor-pointer" title="Ketik gambar untuk kemas kini foto">
                                <input name="photo" type="file" accept="image/*" class="hidden" onchange="if(this.files?.length) this.form.submit()">
                                @if($member->photo_path)
                                    <img id="fam-preview-{{ $member->id }}" src="{{ asset('storage/' . $member->photo_path) }}" alt="{{ $member->name }}" class="w-12 h-12 rounded-full object-cover border-2 {{ $member->needsPhotoRenewal() ? 'border-amber-400' : 'border-emerald-500' }} group-hover:opacity-90 transition">
                                @else
                                    <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-800 font-bold flex items-center justify-center border border-dashed border-amber-400 group-hover:bg-amber-200/70 transition">
                                        {{ mb_substr($member->name, 0, 1) }}
                                    </div>
                                @endif
                                <span class="absolute -bottom-0.5 -right-0.5 w-5 h-5 rounded-full bg-slate-900 text-white flex items-center justify-center border border-white shadow-xs group-hover:bg-teal-700 transition">
                                    <svg class="w-2.5 h-2.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </span>
                            </label>
                        </form>
                        <div class="min-w-0">
                            <div class="font-semibold text-sm text-slate-900 uppercase truncate">{{ $member->name }}</div>
                            <div class="text-xs text-slate-600">
                                {{ $member->relationship }}
                                @if($memberAge !== null) &bull; {{ $memberAge }} tahun @endif
                                @if($member->date_of_birth) &bull; Lahir: {{ $member->date_of_birth->format('d/m/Y') }} @endif
                            </div>
                            @if($member->ic_number || $member->occupation || $member->phone_e164)
                                <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap gap-x-2.5 gap-y-0.5">
                                    @if($member->ic_number)
                                        <span>No. KP: <strong class="font-mono text-slate-700">{{ $member->ic_number }}</strong></span>
                                    @endif
                                    @if($member->occupation)
                                        <span>Pekerjaan: <strong class="text-slate-700">{{ $member->occupation }}</strong></span>
                                    @endif
                                    @if($member->phone_e164)
                                        <span>Tel: <strong class="font-mono text-slate-700">{{ $member->phone_e164 }}</strong></span>
                                    @endif
                                </div>
                            @endif
                            @if($member->needsPhotoRenewal())
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">Ketik gambar untuk kemas kini</span>
                            @else
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800">Sah sehingga {{ $member->photoExpiresAt()?->format('d/m/Y') }}</span>
                            @endif
                        </div>
                    </div>

                    @if($canDeleteMember)
                        <form method="POST" action="{{ route('profile.family.destroy', $member) }}" onsubmit="return confirm('Padam rekod ahli keluarga ini?')" class="shrink-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="touch-target px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 rounded-lg cursor-pointer">
                                Padam
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500 py-2">Tiada ahli keluarga didaftarkan lagi.</p>
            @endforelse
        </div>
    </section>

    {{-- Popup Modal: Add Family Member --}}
    <dialog id="add-family-modal" class="rounded-2xl p-0 max-w-lg w-[94vw] max-h-[90dvh] overflow-y-auto overflow-x-hidden backdrop:bg-slate-900/60 shadow-2xl border border-slate-200 m-auto">
        <div class="sticky top-0 z-10 bg-white border-b border-slate-200 px-5 py-3.5 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-slate-900 text-base">Tambah Ahli Keluarga</h3>
                <p class="text-[11px] text-slate-500">Maklumat teks akan ditukar ke huruf besar secara automatik.</p>
            </div>
            <button type="button" onclick="closeAddFamilyModal()" aria-label="Tutup" class="touch-target w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900 cursor-pointer">✕</button>
        </div>

        <form method="POST" action="{{ route('profile.family.store') }}" enctype="multipart/form-data" class="p-5 space-y-4">
            @csrf
            <div class="flex items-center gap-3.5 pb-2 border-b border-slate-100">
                <label class="relative group cursor-pointer shrink-0" title="Ketik untuk ambil gambar atau pilih dari galeri">
                    <input name="photo" type="file" accept="image/*" class="hidden" onchange="previewFile(this, 'new-family-preview', 'new-family-placeholder')">
                    <div id="new-family-placeholder" class="w-16 h-16 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center border-2 border-dashed border-slate-300 group-hover:border-teal-500 group-hover:text-teal-600 transition">
                        <svg class="w-7 h-7" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <img id="new-family-preview" src="" alt="Pratonton" class="hidden w-16 h-16 rounded-full object-cover border-2 border-teal-500">
                    <span class="absolute bottom-0 right-0 w-6 h-6 rounded-full bg-slate-900 text-white flex items-center justify-center border-2 border-white shadow-xs group-hover:bg-teal-700 transition">
                        <svg class="w-3 h-3" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                </label>
                <div class="text-xs text-slate-600">
                    <div class="font-semibold text-slate-800">Foto Ahli Keluarga</div>
                    <p class="mt-0.5 text-slate-500">Ketik gambar untuk buka kamera (depan/belakang) atau pilih dari galeri.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label for="family_name" class="block text-xs font-medium text-slate-700 mb-1">Nama Ahli Keluarga</label>
                    <input id="family_name" name="name" type="text" value="{{ old('name') }}" required
                           placeholder="NAMA PENUH"
                           oninput="forceUppercase(this)"
                           class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white uppercase">
                </div>
                <div class="min-w-0">
                    <label for="family_relationship" class="block text-xs font-medium text-slate-700 mb-1">Hubungan</label>
                    <select id="family_relationship" name="relationship" required class="w-full min-w-0 max-w-full box-border touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="Pasangan" @selected(old('relationship') === 'Pasangan')>Pasangan</option>
                        <option value="Anak" @selected(old('relationship') === 'Anak')>Anak</option>
                        <option value="Ibu / Bapa" @selected(old('relationship') === 'Ibu / Bapa')>Ibu / Bapa</option>
                        <option value="Tanggungan Lain" @selected(old('relationship') === 'Tanggungan Lain')>Tanggungan Lain</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label for="family_dob" class="block text-xs font-medium text-slate-700 truncate">Tarikh Lahir</label>
                        <span id="family-age-display" class="text-[11px] font-semibold text-teal-700 shrink-0">Umur: -</span>
                    </div>
                    <input id="family_dob" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}"
                           max="{{ now()->toDateString() }}"
                           onchange="updateCalculatedAge(this)" oninput="updateCalculatedAge(this)"
                           class="block w-full min-w-0 max-w-full box-border appearance-none touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                </div>
                <div>
                    <label for="family_ic" class="block text-xs font-medium text-slate-700 mb-1">No. Kad Pengenalan</label>
                    <input id="family_ic" name="ic_number" type="text" maxlength="20" value="{{ old('ic_number') }}"
                           placeholder="900101-14-5678"
                           oninput="forceUppercase(this)"
                           class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white uppercase">
                </div>
                <div>
                    <label for="family_occupation" class="block text-xs font-medium text-slate-700 mb-1">Pekerjaan</label>
                    <input id="family_occupation" name="occupation" type="text" maxlength="120" value="{{ old('occupation') }}"
                           placeholder="CONTOH: JURURAWAT / PELAJAR"
                           oninput="forceUppercase(this)"
                           class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white uppercase">
                </div>
                <div class="sm:col-span-2">
                    <label for="family_phone" class="block text-xs font-medium text-slate-700 mb-1">No. Telefon</label>
                    <input id="family_phone" name="phone" type="tel" maxlength="32" value="{{ old('phone') }}"
                           placeholder="012-3456789"
                           class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeAddFamilyModal()" class="touch-target px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-semibold hover:bg-slate-50 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="touch-target rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm px-5 py-2 cursor-pointer">
                    Simpan Ahli
                </button>
            </div>
        </form>
    </dialog>
    @endif
</div>

<script>
function forceUppercase(input) {
    const start = input.selectionStart;
    const end = input.selectionEnd;
    input.value = input.value.toUpperCase();
    if (start !== null && end !== null) {
        input.setSelectionRange(start, end);
    }
}

function updateCalculatedAge(dobInput) {
    const display = document.getElementById('family-age-display');
    if (!display) return;
    if (!dobInput || !dobInput.value) {
        display.textContent = 'Umur: -';
        return;
    }
    const parts = dobInput.value.split('-').map(Number);
    if (parts.length !== 3) return;
    const dob = new Date(parts[0], parts[1] - 1, parts[2]);
    const today = new Date();
    if (dob > today) {
        display.textContent = 'Tarikh tidak sah';
        return;
    }
    let age = today.getFullYear() - dob.getFullYear();
    const m = today.getMonth() - dob.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) {
        age--;
    }
    if (age === 0) {
        let months = (today.getFullYear() - dob.getFullYear()) * 12 + (today.getMonth() - dob.getMonth());
        if (today.getDate() < dob.getDate()) months--;
        display.textContent = months > 0 ? `Umur: ${months} bulan` : 'Umur: < 1 bulan';
    } else {
        display.textContent = `Umur: ${age} tahun`;
    }
}

function openAddFamilyModal() {
    const modal = document.getElementById('add-family-modal');
    if (modal && !modal.open) {
        modal.showModal();
    }
}

function closeAddFamilyModal() {
    const modal = document.getElementById('add-family-modal');
    if (modal && modal.open) {
        modal.close();
    }
}

function previewFile(input, previewId, placeholderId) {
    const file = input.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (e) => {
        const img = document.getElementById(previewId);
        if (img) {
            img.src = e.target.result;
            img.classList.remove('hidden');
        }
        if (placeholderId) {
            document.getElementById(placeholderId)?.classList.add('hidden');
        }
    };
    reader.readAsDataURL(file);
}

document.addEventListener('DOMContentLoaded', () => {
    const dobInput = document.getElementById('family_dob');
    if (dobInput && dobInput.value) {
        updateCalculatedAge(dobInput);
    }
    @if($errors->hasAny(['name', 'relationship', 'date_of_birth', 'ic_number', 'occupation', 'phone']) || ($errors->has('photo') && old('name')))
        openAddFamilyModal();
    @endif
});
</script>
    @endif
@endsection
