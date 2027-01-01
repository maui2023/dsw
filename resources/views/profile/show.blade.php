@extends('layouts.app')
@section('title', 'Profil & Keluarga — RKAT Desa Setia Wira')
@section('page_title', $user->isSuperadmin() ? 'Profil Saya' : 'Profil & Ahli Keluarga')

@section('content')
<div class="space-y-6">
    @if(session('photo_renewal_required') || $user->needsPhotoRenewal())
        <div class="rounded-2xl bg-amber-50 border border-amber-300 px-4 py-3.5 text-sm text-amber-950 flex items-start gap-3">
            <span class="text-lg leading-none" aria-hidden="true">!</span>
            <div>
                <div class="font-bold">Pembaharuan Gambar Selfie 6 Bulan Diperlukan</div>
                <p class="text-xs mt-0.5">
                    {{ session('photo_renewal_required') ?? 'Sila kemas kini gambar selfie anda dan semua ahli keluarga setiap 6 bulan untuk terus mengakses papan pemuka.' }}
                </p>
            </div>
        </div>
    @endif

    {{-- Profile Card --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="flex flex-wrap items-center gap-4 mb-5">
            @if($user->avatar_path)
                <img id="avatar-preview" src="{{ asset('storage/' . $user->avatar_path) }}" alt="Foto profil" class="w-20 h-20 rounded-full object-cover border-2 {{ $user->ownPhotoExpired() ? 'border-amber-400' : 'border-emerald-500' }}">
            @else
                <div id="avatar-placeholder" class="w-20 h-20 rounded-full bg-teal-100 text-teal-800 font-bold text-2xl flex items-center justify-center border-2 border-dashed border-amber-400">
                    {{ mb_substr($user->name, 0, 1) }}
                </div>
                <img id="avatar-preview" src="" alt="Pratonton selfie" class="hidden w-20 h-20 rounded-full object-cover border-2 border-teal-500">
            @endif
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
                @if($user->role === 'member')
                    @if($user->ownPhotoExpired())
                        <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">
                            Gambar selfie perlu dikemas kini
                        </span>
                    @else
                        <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                            Sah sehingga {{ $user->photoExpiresAt()?->format('d/m/Y') }}
                        </span>
                    @endif
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" name="avatar_data" id="avatar-data-input">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-2.5">
                <label class="block text-sm font-semibold text-slate-800">Gambar Selfie / Profil (Rekod 6 Bulan)</label>
                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick="openCameraModal('avatar-data-input', 'avatar-preview', 'avatar-placeholder', 'user')"
                            class="touch-target px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                        Ambil Selfie (Kamera)
                    </button>
                    <label class="touch-target inline-flex items-center px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-100 cursor-pointer">
                        Muat Naik Fail
                        <input name="avatar" type="file" accept="image/*" capture="user" class="hidden" onchange="previewFile(this, 'avatar-preview', 'avatar-placeholder')">
                    </label>
                </div>
                <p class="text-[11px] text-slate-500">Anda boleh ambil selfie terus guna kamera telefon/komputer atau muat naik gambar baharu.</p>
            </div>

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
                <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        @if($member->photo_path)
                            <img id="fam-preview-{{ $member->id }}" src="{{ asset('storage/' . $member->photo_path) }}" alt="{{ $member->name }}" class="w-12 h-12 rounded-full object-cover border-2 {{ $member->needsPhotoRenewal() ? 'border-amber-400' : 'border-emerald-500' }}">
                        @else
                            <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-800 font-bold flex items-center justify-center border border-dashed border-amber-400">
                                {{ mb_substr($member->name, 0, 1) }}
                            </div>
                        @endif
                        <div>
                            <div class="font-semibold text-sm text-slate-900 uppercase">{{ $member->name }}</div>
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
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">Perlu gambar baharu</span>
                            @else
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800">Sah sehingga {{ $member->photoExpiresAt()?->format('d/m/Y') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('profile.family.photo', $member) }}" enctype="multipart/form-data" class="flex items-center gap-1.5">
                            @csrf
                            <input type="hidden" name="photo_data" id="fam-data-{{ $member->id }}">
                            <button type="button" onclick="openCameraModal('fam-data-{{ $member->id }}', 'fam-preview-{{ $member->id }}', null, 'user', this.form)"
                                    class="touch-target px-2.5 py-1.5 rounded-lg bg-teal-50 border border-teal-200 text-teal-800 text-xs font-semibold cursor-pointer">
                                Snap
                            </button>
                            <label class="touch-target inline-flex items-center px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-semibold cursor-pointer">
                                Upload
                                <input name="photo" type="file" accept="image/*" class="hidden" onchange="this.form.submit()">
                            </label>
                        </form>
                        @if($canDeleteMember)
                            <form method="POST" action="{{ route('profile.family.destroy', $member) }}" onsubmit="return confirm('Padam rekod ahli keluarga ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="touch-target px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 rounded-lg cursor-pointer">
                                    Padam
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500 py-2">Tiada ahli keluarga didaftarkan lagi.</p>
            @endforelse
        </div>
    </section>

    {{-- Popup Modal: Add Family Member --}}
    <dialog id="add-family-modal" class="rounded-2xl p-0 max-w-lg w-[94vw] max-h-[90dvh] overflow-y-auto backdrop:bg-slate-900/60 shadow-2xl border border-slate-200 m-auto">
        <div class="sticky top-0 z-10 bg-white border-b border-slate-200 px-5 py-3.5 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-slate-900 text-base">Tambah Ahli Keluarga</h3>
                <p class="text-[11px] text-slate-500">Maklumat teks akan ditukar ke huruf besar secara automatik.</p>
            </div>
            <button type="button" onclick="closeAddFamilyModal()" aria-label="Tutup" class="touch-target w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900 cursor-pointer">✕</button>
        </div>

        <form method="POST" action="{{ route('profile.family.store') }}" enctype="multipart/form-data" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="photo_data" id="new-family-photo-data">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label for="family_name" class="block text-xs font-medium text-slate-700 mb-1">Nama Ahli Keluarga</label>
                    <input id="family_name" name="name" type="text" value="{{ old('name') }}" required
                           placeholder="NAMA PENUH"
                           oninput="forceUppercase(this)"
                           class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white uppercase">
                </div>
                <div>
                    <label for="family_relationship" class="block text-xs font-medium text-slate-700 mb-1">Hubungan</label>
                    <select id="family_relationship" name="relationship" required class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="Pasangan" @selected(old('relationship') === 'Pasangan')>Pasangan</option>
                        <option value="Anak" @selected(old('relationship') === 'Anak')>Anak</option>
                        <option value="Ibu / Bapa" @selected(old('relationship') === 'Ibu / Bapa')>Ibu / Bapa</option>
                        <option value="Tanggungan Lain" @selected(old('relationship') === 'Tanggungan Lain')>Tanggungan Lain</option>
                    </select>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="family_dob" class="block text-xs font-medium text-slate-700">Tarikh Lahir</label>
                        <span id="family-age-display" class="text-[11px] font-semibold text-teal-700">Umur: -</span>
                    </div>
                    <input id="family_dob" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}"
                           max="{{ now()->toDateString() }}"
                           onchange="updateCalculatedAge(this)" oninput="updateCalculatedAge(this)"
                           class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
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

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 flex flex-wrap items-center gap-2">
                <button type="button" onclick="openCameraModal('new-family-photo-data', 'new-family-preview', null, 'user')"
                        class="touch-target px-3 py-1.5 rounded-lg bg-teal-700 text-white text-xs font-semibold cursor-pointer">
                    Snap Selfie
                </button>
                <label class="touch-target inline-flex items-center px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-semibold cursor-pointer">
                    Upload Gambar
                    <input name="photo" type="file" accept="image/*" class="hidden" onchange="previewFile(this, 'new-family-preview', null)">
                </label>
                <img id="new-family-preview" src="" alt="Pratonton" class="hidden w-10 h-10 rounded-full object-cover border border-teal-500">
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

{{-- Live Camera Modal --}}
<dialog id="camera-modal" class="rounded-2xl p-0 max-w-md w-[92vw] backdrop:bg-slate-900/70 shadow-2xl">
    <div class="bg-slate-900 text-white p-4 space-y-3">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-sm">Ambil Gambar Kamera</h3>
            <button type="button" onclick="closeCameraModal()" class="touch-target w-8 h-8 rounded-lg hover:bg-slate-800 cursor-pointer">✕</button>
        </div>
        <video id="camera-video" autoplay playsinline class="w-full rounded-xl bg-black aspect-[4/3] object-cover"></video>
        <canvas id="camera-canvas" class="hidden"></canvas>
        <p id="camera-error" class="hidden text-xs text-amber-300"></p>
        <div class="flex gap-2">
            <button type="button" onclick="captureCameraSnapshot()" class="flex-1 touch-target rounded-xl bg-teal-600 hover:bg-teal-500 text-white font-semibold text-sm cursor-pointer">
                Tangkap Gambar
            </button>
            <button type="button" onclick="closeCameraModal()" class="touch-target px-4 rounded-xl bg-slate-800 text-slate-200 text-sm cursor-pointer">
                Batal
            </button>
        </div>
    </div>
</dialog>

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

document.addEventListener('DOMContentLoaded', () => {
    const dobInput = document.getElementById('family_dob');
    if (dobInput && dobInput.value) {
        updateCalculatedAge(dobInput);
    }
    @if($errors->hasAny(['name', 'relationship', 'date_of_birth', 'ic_number', 'occupation', 'phone', 'photo', 'photo_data']))
        openAddFamilyModal();
    @endif
});

let camStream = null;
let camTargetInput = null;
let camPreviewImg = null;
let camPlaceholder = null;
let camAutoSubmitForm = null;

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

async function openCameraModal(inputId, previewId, placeholderId, facingMode = 'user', autoSubmitForm = null) {
    camTargetInput = document.getElementById(inputId);
    camPreviewImg = previewId ? document.getElementById(previewId) : null;
    camPlaceholder = placeholderId ? document.getElementById(placeholderId) : null;
    camAutoSubmitForm = autoSubmitForm;

    const modal = document.getElementById('camera-modal');
    const video = document.getElementById('camera-video');
    const errEl = document.getElementById('camera-error');
    errEl.classList.add('hidden');

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        errEl.textContent = 'Kamera tidak disokong pada pelayar ini. Sila gunakan butang Muat Naik Fail.';
        errEl.classList.remove('hidden');
        modal.showModal();
        return;
    }

    try {
        camStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode }, audio: false });
        video.srcObject = camStream;
        modal.showModal();
    } catch (e) {
        errEl.textContent = 'Akses kamera ditolak atau tidak tersedia. Sila guna butang Muat Naik Fail.';
        errEl.classList.remove('hidden');
        modal.showModal();
    }
}

function captureCameraSnapshot() {
    const video = document.getElementById('camera-video');
    const canvas = document.getElementById('camera-canvas');
    if (!video.videoWidth) return;

    const maxW = 960;
    const scale = Math.min(1, maxW / video.videoWidth);
    canvas.width = Math.round(video.videoWidth * scale);
    canvas.height = Math.round(video.videoHeight * scale);
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

    const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
    if (camTargetInput) camTargetInput.value = dataUrl;
    if (camPreviewImg) {
        camPreviewImg.src = dataUrl;
        camPreviewImg.classList.remove('hidden');
    }
    if (camPlaceholder) camPlaceholder.classList.add('hidden');

    const formToSubmit = camAutoSubmitForm;
    closeCameraModal();
    if (formToSubmit) formToSubmit.submit();
}

function closeCameraModal() {
    const modal = document.getElementById('camera-modal');
    if (camStream) {
        camStream.getTracks().forEach(t => t.stop());
        camStream = null;
    }
    if (modal.open) modal.close();
}
</script>
@endsection
