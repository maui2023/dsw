@extends('layouts.app')
@section('title', 'Laporan Kerosakan — RKAT Desa Setia Wira')
@section('page_title', 'Laporan Kerosakan')

@section('content')
<div class="space-y-6">
    {{-- Submit New Ticket (Not for Superadmin) --}}
    @if(!$user->isSuperadmin())
        <details class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs" open>
        <summary class="font-bold text-slate-900 cursor-pointer touch-target flex items-center justify-between">
            <span>+ Hantar Laporan Kerosakan Baharu</span>
            @if($currentUnit)
                <span class="text-xs font-medium text-teal-700">Unit {{ $currentUnit->unit_code }}</span>
            @endif
        </summary>

        <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tajuk Kerosakan</label>
                    <input name="title" type="text" required placeholder="Contoh: Paip sinki dapur bocor"
                           class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
                    <select name="category" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                        <option value="Paip & Air">Paip &amp; Air</option>
                        <option value="Elektrik">Elektrik</option>
                        <option value="Struktur & Pintu">Struktur &amp; Pintu</option>
                        <option value="Kawasan Awam / Lif">Kawasan Awam / Lif</option>
                        <option value="Am">Am</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @if(!$currentUnit)
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Blok</label>
                        <select name="block_id" required class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                            @foreach($blocks as $blk)
                                <option value="{{ $blk->id }}" @selected($blk->code === 'J')>{{ $blk->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Lokasi Terperinci</label>
                    <input name="location_detail" type="text" value="{{ $currentUnit ? 'Unit ' . $currentUnit->unit_code : '' }}"
                           placeholder="Contoh: Bilik air utama / Koridor"
                           class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tahap Keterukan</label>
                    <select name="severity" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                        <option value="low">Rendah</option>
                        <option value="medium" selected>Sederhana</option>
                        <option value="high">Tinggi</option>
                        <option value="urgent">Kecemasan</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Penerangan Kerosakan</label>
                <textarea name="description" rows="3" required placeholder="Nyatakan butiran kerosakan dengan jelas..."
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm"></textarea>
            </div>

            {{-- Photos: Camera Snap + Upload (Max 5) --}}
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="text-sm font-semibold text-slate-800">Gambar Kerosakan (Maksimum 5 gambar)</label>
                    <span id="ticket-photo-count" class="text-xs font-semibold text-teal-700">0 / 5 gambar</span>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick="openTicketCamera()"
                            class="touch-target px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                        Ambil Gambar (Kamera)
                    </button>
                    <label class="touch-target inline-flex items-center px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-100 cursor-pointer">
                        Pilih Gambar (Maks 5)
                        <input id="ticket-photos-input" name="photos[]" type="file" accept="image/*" multiple class="hidden" onchange="handleTicketFiles(this)">
                    </label>
                </div>

                <div id="ticket-captured-inputs"></div>
                <div id="ticket-photo-previews" class="grid grid-cols-3 sm:grid-cols-5 gap-2"></div>
            </div>

            {{-- Video: Max 1 Video, 60 Seconds Max --}}
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-2">
                <label for="ticket-video-input" class="block text-sm font-semibold text-slate-800">
                    Video Kerosakan (Maksimum 1 video &bull; <span class="text-rose-700">60 saat sahaja</span>)
                </label>
                <input type="hidden" name="video_duration" id="ticket-video-duration">
                <input id="ticket-video-input" name="video" type="file" accept="video/mp4,video/webm,video/quicktime,video/*"
                       onchange="checkTicketVideo(this)"
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-900 file:text-white hover:file:bg-slate-800">
                <p id="ticket-video-status" class="text-[11px] text-slate-500">
                    Had tempoh: 60 saat sahaja. Video disyorkan dimampatkan sebelum dimuat naik (maks 30MB).
                </p>
            </div>

            <button type="submit" class="touch-target px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-semibold text-sm cursor-pointer">
                Hantar Laporan
            </button>
        </form>
    </details>

    {{-- Camera Modal for Maintenance Photos --}}
    <dialog id="ticket-camera-modal" class="rounded-2xl p-0 max-w-md w-[92vw] backdrop:bg-slate-900/70 shadow-2xl">
        <div class="bg-slate-900 text-white p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-sm">Snap Gambar Kerosakan</h3>
                <button type="button" onclick="closeTicketCamera()" class="touch-target w-8 h-8 rounded-lg hover:bg-slate-800 cursor-pointer">✕</button>
            </div>
            <video id="ticket-cam-video" autoplay playsinline class="w-full rounded-xl bg-black aspect-[4/3] object-cover"></video>
            <canvas id="ticket-cam-canvas" class="hidden"></canvas>
            <p id="ticket-cam-error" class="hidden text-xs text-amber-300"></p>
            <div class="flex gap-2">
                <button type="button" onclick="snapTicketPhoto()" class="flex-1 touch-target rounded-xl bg-teal-600 hover:bg-teal-500 text-white font-semibold text-sm cursor-pointer">
                    Tangkap Gambar
                </button>
                <button type="button" onclick="closeTicketCamera()" class="touch-target px-4 rounded-xl bg-slate-800 text-slate-200 text-sm cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </dialog>

    <script>
    let ticketCamStream = null;
    let ticketCapturedList = [];

    function updateTicketPhotoCount() {
        const fileCount = document.getElementById('ticket-photos-input')?.files?.length || 0;
        const total = fileCount + ticketCapturedList.length;
        const el = document.getElementById('ticket-photo-count');
        if (el) el.textContent = `${total} / 5 gambar`;
    }

    function renderTicketPreviews() {
        const previews = document.getElementById('ticket-photo-previews');
        const hiddenWrap = document.getElementById('ticket-captured-inputs');
        if (!previews || !hiddenWrap) return;

        previews.innerHTML = '';
        hiddenWrap.innerHTML = '';

        ticketCapturedList.forEach((dataUrl, idx) => {
            const box = document.createElement('div');
            box.className = 'relative rounded-lg overflow-hidden border border-teal-300 aspect-square bg-slate-100';
            box.innerHTML = `<img src="${dataUrl}" class="w-full h-full object-cover" alt="Kamera ${idx + 1}">
                <button type="button" onclick="removeCapturedPhoto(${idx})" class="absolute top-1 right-1 w-6 h-6 rounded-full bg-rose-600 text-white text-xs font-bold cursor-pointer">✕</button>`;
            previews.appendChild(box);

            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'captured_photos[]';
            inp.value = dataUrl;
            hiddenWrap.appendChild(inp);
        });

        const files = document.getElementById('ticket-photos-input')?.files || [];
        Array.from(files).forEach((file) => {
            const box = document.createElement('div');
            box.className = 'relative rounded-lg overflow-hidden border border-slate-300 aspect-square bg-slate-100';
            const img = document.createElement('img');
            img.className = 'w-full h-full object-cover';
            img.src = URL.createObjectURL(file);
            box.appendChild(img);
            previews.appendChild(box);
        });

        updateTicketPhotoCount();
    }

    function removeCapturedPhoto(idx) {
        ticketCapturedList.splice(idx, 1);
        renderTicketPreviews();
    }

    function handleTicketFiles(input) {
        if (input.files.length + ticketCapturedList.length > 5) {
            alert('Maksimum 5 gambar sahaja dibenarkan bagi setiap laporan.');
            input.value = '';
        }
        renderTicketPreviews();
    }

    async function openTicketCamera() {
        const fileCount = document.getElementById('ticket-photos-input')?.files?.length || 0;
        if (fileCount + ticketCapturedList.length >= 5) {
            alert('Anda sudah mencapai had maksimum 5 gambar.');
            return;
        }
        const modal = document.getElementById('ticket-camera-modal');
        const video = document.getElementById('ticket-cam-video');
        const err = document.getElementById('ticket-cam-error');
        err.classList.add('hidden');

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            err.textContent = 'Kamera tidak disokong pada pelayar ini. Sila guna butang Pilih Gambar.';
            err.classList.remove('hidden');
            modal.showModal();
            return;
        }

        try {
            ticketCamStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            video.srcObject = ticketCamStream;
            modal.showModal();
        } catch (e) {
            err.textContent = 'Akses kamera ditolak atau tidak tersedia.';
            err.classList.remove('hidden');
            modal.showModal();
        }
    }

    function snapTicketPhoto() {
        const video = document.getElementById('ticket-cam-video');
        const canvas = document.getElementById('ticket-cam-canvas');
        if (!video.videoWidth) return;

        const maxW = 1280;
        const scale = Math.min(1, maxW / video.videoWidth);
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

        const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
        ticketCapturedList.push(dataUrl);
        renderTicketPreviews();
        closeTicketCamera();
    }

    function closeTicketCamera() {
        const modal = document.getElementById('ticket-camera-modal');
        if (ticketCamStream) {
            ticketCamStream.getTracks().forEach(t => t.stop());
            ticketCamStream = null;
        }
        if (modal.open) modal.close();
    }

    function checkTicketVideo(input) {
        const file = input.files?.[0];
        const statusEl = document.getElementById('ticket-video-status');
        const durInput = document.getElementById('ticket-video-duration');
        durInput.value = '';
        if (!file) return;

        const tempVideo = document.createElement('video');
        tempVideo.preload = 'metadata';
        tempVideo.onloadedmetadata = () => {
            window.URL.revokeObjectURL(tempVideo.src);
            const dur = tempVideo.duration || 0;
            if (dur > 60) {
                alert(`Video terlalu panjang (${Math.ceil(dur)} saat). Had maksimum ialah 60 saat sahaja.`);
                input.value = '';
                durInput.value = '';
                statusEl.textContent = 'Video ditolak kerana melebihi 60 saat. Sila pilih video <= 60 saat.';
                statusEl.className = 'text-[11px] text-rose-700 font-semibold';
            } else {
                durInput.value = Math.ceil(dur);
                const sizeMb = (file.size / (1024 * 1024)).toFixed(1);
                statusEl.textContent = `Video sah: ${Math.ceil(dur)} saat (${sizeMb} MB).`;
                statusEl.className = 'text-[11px] text-emerald-700 font-semibold';
            }
        };
        tempVideo.src = URL.createObjectURL(file);
    }
    </script>
    @endif

    {{-- Tickets List --}}
    <div class="space-y-3">
        @forelse($tickets as $ticket)
            <a href="{{ route('tickets.show', $ticket) }}" class="block bg-white rounded-2xl border border-slate-200 p-4 hover:border-teal-400 transition shadow-xs">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                            <span class="font-semibold text-slate-700">{{ $ticket->unit?->unit_code ?? $ticket->block?->name }}</span>
                            <span>&bull;</span>
                            <span>{{ $ticket->category }}</span>
                            <span>&bull;</span>
                            <span>{{ $ticket->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                        <h3 class="font-bold text-slate-900 truncate">{{ $ticket->title }}</h3>
                        <p class="text-xs text-slate-600 mt-1 line-clamp-2">{{ $ticket->description }}</p>
                    </div>
                    <span class="shrink-0 px-2.5 py-1 rounded-full text-xs font-semibold
                        {{ $ticket->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($ticket->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                        {{ $ticket->statusLabel() }}
                    </span>
                </div>
            </a>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Tiada laporan kerosakan direkodkan.
            </div>
        @endforelse
    </div>

    <div>{{ $tickets->links() }}</div>
</div>
@endsection
