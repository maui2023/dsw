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
                    <input name="name" type="text" value="{{ old('name', $user->name) }}" required
                           class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">No. Telefon WhatsApp</label>
                    <input name="phone" type="text" value="{{ old('phone', $user->phone_e164) }}" placeholder="0123456789"
                           class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
            </div>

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
        <div>
            <h3 class="text-base font-bold text-slate-900">Senarai Ahli Keluarga / Tanggungan</h3>
            <p class="text-xs text-slate-500">Setiap ahli keluarga juga perlu mempunyai gambar terkini (diperbaharui setiap 6 bulan).</p>
        </div>

        <form method="POST" action="{{ route('profile.family.store') }}" enctype="multipart/form-data" class="space-y-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
            @csrf
            <input type="hidden" name="photo_data" id="new-family-photo-data">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input name="name" type="text" required placeholder="Nama Ahli Keluarga" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <select name="relationship" required class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="Pasangan">Pasangan</option>
                    <option value="Anak">Anak</option>
                    <option value="Ibu / Bapa">Ibu / Bapa</option>
                    <option value="Tanggungan Lain">Tanggungan Lain</option>
                </select>
                <input name="age" type="number" min="0" max="120" placeholder="Umur" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="openCameraModal('new-family-photo-data', 'new-family-preview', null, 'user')"
                        class="touch-target px-3 py-1.5 rounded-lg bg-teal-700 text-white text-xs font-semibold cursor-pointer">
                    Snap Selfie
                </button>
                <label class="touch-target inline-flex items-center px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-semibold cursor-pointer">
                    Upload Gambar
                    <input name="photo" type="file" accept="image/*" class="hidden" onchange="previewFile(this, 'new-family-preview', null)">
                </label>
                <img id="new-family-preview" src="" alt="Pratonton" class="hidden w-10 h-10 rounded-full object-cover border border-teal-500">
                <button type="submit" class="sm:ml-auto touch-target rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm px-4 py-2 cursor-pointer">
                    + Tambah Ahli
                </button>
            </div>
        </form>

        <div class="divide-y divide-slate-100">
            @forelse($familyMembers as $member)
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
                            <div class="font-semibold text-sm text-slate-900">{{ $member->name }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $member->relationship }}
                                @if($member->age !== null) &bull; {{ $member->age }} tahun @endif
                            </div>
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
                        <form method="POST" action="{{ route('profile.family.destroy', $member) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="touch-target px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 rounded-lg cursor-pointer">
                                Padam
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500 py-2">Tiada ahli keluarga didaftarkan lagi.</p>
            @endforelse
        </div>
    </section>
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
