@extends('layouts.app')
@section('title', 'Pengurusan Penghuni & Jawatan — ' . ($blocks->count() === 1 ? $blocks->first()->name : 'Blok Diurus'))
@section('page_title', 'Penghuni & Jawatan')

@section('content')
<div class="space-y-5">
    {{-- KPI Summary Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ route('manager.residents', array_filter(['block_id' => $selectedBlockId])) }}"
           class="bg-white rounded-2xl border {{ $filter === 'all' ? 'border-slate-900 ring-1 ring-slate-900/10' : 'border-slate-200' }} p-3.5 shadow-xs hover:border-slate-400 transition">
            <div class="text-[11px] font-medium text-slate-500">Jumlah Penghuni</div>
            <div class="text-xl font-extrabold text-slate-900 mt-0.5">{{ $stats['total_residents'] }}</div>
        </a>
        <a href="{{ route('manager.residents', array_filter(['block_id' => $selectedBlockId, 'filter' => 'ajk'])) }}"
           class="bg-white rounded-2xl border {{ $filter === 'ajk' ? 'border-teal-600 ring-1 ring-teal-500/20' : 'border-slate-200' }} p-3.5 shadow-xs hover:border-teal-400 transition">
            <div class="text-[11px] font-medium text-slate-500">Ada Jawatan AJK</div>
            <div class="text-xl font-extrabold text-teal-700 mt-0.5">{{ $stats['ajk_count'] }}</div>
        </a>
        <a href="{{ route('manager.residents', array_filter(['block_id' => $selectedBlockId, 'filter' => 'no_ajk'])) }}"
           class="bg-white rounded-2xl border {{ $filter === 'no_ajk' ? 'border-slate-500 ring-1 ring-slate-400/20' : 'border-slate-200' }} p-3.5 shadow-xs hover:border-slate-400 transition">
            <div class="text-[11px] font-medium text-slate-500">Tiada Jawatan</div>
            <div class="text-xl font-extrabold text-slate-700 mt-0.5">{{ $stats['no_ajk_count'] }}</div>
        </a>
        <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-xs">
            <div class="text-[11px] font-medium text-slate-500">Rekod Perubahan</div>
            <div class="text-xl font-extrabold text-amber-700 mt-0.5">{{ $stats['history_count'] }}</div>
        </div>
    </div>

    {{-- Search & Add Committee Role --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
        <form method="GET" action="{{ route('manager.residents') }}" class="flex flex-wrap gap-2.5">
            @if($blocks->count() > 1)
                <select name="block_id" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Blok</option>
                    @foreach($blocks as $blk)
                        <option value="{{ $blk->id }}" @selected($selectedBlockId === $blk->id)>{{ $blk->name }}</option>
                    @endforeach
                </select>
            @endif
            <select name="filter" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="all" @selected($filter === 'all')>Semua Penghuni</option>
                <option value="ajk" @selected($filter === 'ajk')>Pemegang Jawatan AJK</option>
                <option value="no_ajk" @selected($filter === 'no_ajk')>Tiada Jawatan</option>
            </select>
            <input name="q" type="text" value="{{ $search }}" placeholder="Cari nama, unit (J-10-6), no. tentera, telefon..."
                   class="flex-1 min-w-[180px] touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">
                Cari
            </button>
        </form>

        @if($activeBlockForRole)
            <details class="pt-2 border-t border-slate-100">
                <summary class="text-xs font-semibold text-teal-700 cursor-pointer">+ Tambah Nama Jawatan AJK Baharu ({{ $activeBlockForRole->name }})</summary>
                <form method="POST" action="{{ route('blocks.committee-roles.store', $activeBlockForRole) }}" class="mt-2.5 flex flex-wrap gap-2">
                    @csrf
                    <input name="name" type="text" required maxlength="100" placeholder="Contoh: Biro Sukan &amp; Kebajikan"
                           class="flex-1 min-w-[200px] touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                        + Tambah Jawatan
                    </button>
                </form>
            </details>
        @endif
    </div>

    {{-- Residents List --}}
    <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($residents as $resident)
            @php
                $occ = $resident->currentOccupancy;
                $unit = $occ?->unit;
                $activeRoles = $resident->committeeAssignments->where('is_active', true);
                $currentRoleNames = $activeRoles->pluck('role.name')->filter()->values()->all();
                $primaryRoleId = $activeRoles->first()?->committee_role_id;
                $blockRoles = $rolesByBlock->filter(fn ($r) => $r->block_id === null || (int) $r->block_id === (int) ($unit?->block_id))->values();
            @endphp
            <article class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col justify-between gap-3">
                <div class="space-y-2.5">
                    <div class="flex items-start gap-3">
                        @if($resident->avatar_path)
                            <img src="{{ asset('storage/' . $resident->avatar_path) }}" alt="{{ $resident->name }}"
                                 data-lightbox-src="{{ asset('storage/' . $resident->avatar_path) }}"
                                 data-lightbox-title="{{ $resident->name }}"
                                 data-lightbox-subtitle="Unit {{ $unit?->unit_code ?? '-' }}{{ $resident->rank_grade ? ' • ' . $resident->rank_grade : '' }}{{ !empty($currentRoleNames) ? ' • ' . implode(', ', $currentRoleNames) : '' }}"
                                 class="w-12 h-12 rounded-full object-cover border border-slate-200 shrink-0 cursor-zoom-in active:scale-95 transition">
                        @else
                            <div class="w-12 h-12 rounded-full bg-teal-100 text-teal-800 font-bold text-base flex items-center justify-center shrink-0">
                                {{ mb_substr($resident->name, 0, 1) }}
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-sm text-slate-900 leading-snug truncate">{{ $resident->name }}</div>
                            <div class="text-xs text-slate-500">
                                Unit <strong class="text-slate-800">{{ $unit?->unit_code ?? '-' }}</strong>
                                @if($resident->rank_grade) &bull; {{ $resident->rank_grade }} @endif
                            </div>
                            <div class="text-[11px] text-teal-700 font-mono truncate">{{ $resident->phone_e164 ?: 'Tiada telefon' }}</div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        @forelse($activeRoles as $ar)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-teal-50 text-teal-800 border border-teal-200">
                                {{ $ar->role?->name }}
                            </span>
                        @empty
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500">
                                Penghuni Biasa
                            </span>
                        @endforelse
                    </div>

                    <div class="text-[11px] text-slate-500 flex flex-wrap gap-x-3 gap-y-0.5">
                        <span>TMR: <strong class="text-slate-700">{{ $occ?->tmr_date ? $occ->tmr_date->format('d/m/Y') : '-' }}</strong></span>
                        <span>TKR: <strong class="{{ ($occ?->isTkrExpired() ?? false) ? 'text-rose-700' : 'text-slate-700' }}">{{ $occ?->tkr_date ? $occ->tkr_date->format('d/m/Y') : '-' }}</strong></span>
                    </div>
                    <div class="text-[11px] text-slate-500">
                        Login terakhir: <strong class="{{ $resident->last_login_at ? 'text-emerald-700' : 'text-slate-400' }}">{{ $resident->last_login_at ? $resident->last_login_at->timezone('Asia/Kuala_Lumpur')->format('d/m/Y H:i') : 'Belum pernah' }}</strong>
                    </div>
                </div>

                <div class="pt-2.5 border-t border-slate-100">
                    <button type="button"
                            data-resident-id="{{ $resident->id }}"
                            data-resident-name="{{ $resident->name }}"
                            data-unit-code="{{ $unit?->unit_code ?? '-' }}"
                            data-current-roles="{{ implode(', ', $currentRoleNames) }}"
                            data-primary-role-id="{{ $primaryRoleId ?? '' }}"
                            data-roles='@json($blockRoles->map(fn ($r) => ["id" => $r->id, "name" => $r->name])->values())'
                            onclick="openCommitteeModal(this)"
                            class="w-full touch-target px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer transition">
                        {{ $activeRoles->isNotEmpty() ? 'Tukar / Tamatkan Jawatan' : 'Lantik Jawatan AJK' }}
                    </button>
                </div>
            </article>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Tiada penghuni ditemui.
            </div>
        @endforelse
    </section>

    <div>{{ $residents->links() }}</div>

    {{-- History of Committee Changes (with Reason & Letter) --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Sejarah Pertukaran &amp; Surat Sebab Jawatan</h3>
            <p class="text-xs text-slate-500">Rekod audit setiap pelantikan, pertukaran atau penamatan jawatan penghuni blok.</p>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($historyAssignments as $hist)
                <div class="py-3 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2.5 text-xs">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-bold text-slate-900">{{ $hist->user?->name ?? 'Penghuni' }}</span>
                            <span class="text-slate-400">({{ $hist->user?->currentOccupancy?->unit?->unit_code ?? $hist->block?->name }})</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $hist->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                {{ $hist->is_active ? 'DILANTIK: ' : 'DITAMATKAN: ' }}{{ $hist->role?->name }}
                            </span>
                        </div>
                        @if($hist->change_reason)
                            <p class="text-slate-600"><strong>Sebab:</strong> {{ $hist->change_reason }}</p>
                        @endif
                        <div class="text-[11px] text-slate-400">
                            Oleh: {{ $hist->changedBy?->name ?? '-' }} &bull; {{ $hist->updated_at?->format('d/m/Y H:i') }}
                        </div>
                    </div>

                    @if($hist->reason_letter_path)
                        <a href="{{ route('committees.letter', $hist) }}" target="_blank" rel="noopener"
                           class="touch-target shrink-0 inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg border border-teal-200 bg-teal-50 hover:bg-teal-100 text-teal-800 font-semibold text-xs transition">
                            <span>Lihat Surat Sebab</span>
                        </a>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500 py-2">Belum ada rekod pertukaran jawatan berserta surat sebab.</p>
            @endforelse
        </div>
    </section>
</div>

{{-- Modal: Tukar / Lantik / Tamatkan Jawatan (Wajib Sebab + Surat Sebab) --}}
<dialog id="committee-change-modal" class="rounded-2xl p-0 max-w-lg w-[94vw] max-h-[90dvh] overflow-y-auto backdrop:bg-slate-900/60 shadow-2xl border border-slate-200 m-auto">
    <div class="sticky top-0 z-10 bg-white border-b border-slate-200 px-5 py-3.5 flex items-center justify-between">
        <div>
            <h3 class="font-bold text-slate-900 text-base">Urus Jawatan Penghuni</h3>
            <p id="cm-resident-subtitle" class="text-xs text-slate-500"></p>
        </div>
        <button type="button" onclick="closeCommitteeModal()" aria-label="Tutup" class="touch-target w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900 cursor-pointer">✕</button>
    </div>

    <form id="cm-form" method="POST" action="" enctype="multipart/form-data" class="p-5 space-y-4">
        @csrf

        <div id="cm-current-role-box" class="hidden rounded-xl bg-teal-50 border border-teal-200 px-3.5 py-2.5 text-xs text-teal-900">
            Jawatan semasa: <strong id="cm-current-role-text"></strong>
        </div>

        <div>
            <label for="cm-action" class="block text-xs font-semibold text-slate-700 mb-1">Tindakan</label>
            <select id="cm-action" name="action" required onchange="toggleRoleSelect()"
                    class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="assign">Lantik / Tukar ke Jawatan Baharu</option>
                <option value="remove">Tamatkan Jawatan Semasa Sahaja</option>
            </select>
        </div>

        <div id="cm-role-group">
            <label for="cm-role-select" class="block text-xs font-semibold text-slate-700 mb-1">Jawatan Baharu</label>
            <select id="cm-role-select" name="committee_role_id" required
                    class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white"></select>
        </div>

        <div>
            <label for="cm-reason" class="block text-xs font-semibold text-slate-700 mb-1">
                Sebab Pertukaran / Pelantikan <span class="text-rose-600">*</span>
            </label>
            <textarea id="cm-reason" name="change_reason" rows="3" required minlength="5" maxlength="1000"
                      placeholder="Nyatakan sebab dengan jelas (contoh: Pertukaran penugasan, peletakan jawatan, keputusan mesyuarat blok...)"
                      class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 outline-none"></textarea>
        </div>

        <div>
            <label for="cm-letter" class="block text-xs font-semibold text-slate-700 mb-1">
                Muat Naik Surat Sebab (PDF / JPG / PNG, maks 5MB) <span class="text-rose-600">*</span>
            </label>
            <input id="cm-letter" name="reason_letter" type="file" accept=".pdf,image/jpeg,image/png" required
                   class="w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-800 hover:file:bg-teal-100 cursor-pointer border border-slate-200 rounded-xl p-1.5 bg-slate-50">
            <p class="text-[11px] text-slate-500 mt-1">Surat disimpan secara peribadi dan hanya boleh diakses oleh pengurus/admin blok yang berkenaan.</p>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" onclick="closeCommitteeModal()" class="touch-target px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-semibold hover:bg-slate-50 cursor-pointer">
                Batal
            </button>
            <button type="submit" class="touch-target px-5 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold cursor-pointer">
                Simpan Perubahan
            </button>
        </div>
    </form>
</dialog>

<script>
const COMMITTEE_ACTION_BASE = @json(url('/pengurusan/penghuni'));

function openCommitteeModal(btn) {
    const modal = document.getElementById('committee-change-modal');
    const form = document.getElementById('cm-form');
    const subtitle = document.getElementById('cm-resident-subtitle');
    const roleBox = document.getElementById('cm-current-role-box');
    const roleText = document.getElementById('cm-current-role-text');
    const roleSelect = document.getElementById('cm-role-select');
    const actionSelect = document.getElementById('cm-action');

    const id = btn.dataset.residentId;
    const name = btn.dataset.residentName;
    const unit = btn.dataset.unitCode;
    const currentRoles = btn.dataset.currentRoles || '';
    const roles = JSON.parse(btn.dataset.roles || '[]');

    form.action = `${COMMITTEE_ACTION_BASE}/${id}/committee`;
    subtitle.textContent = `${name} • Unit ${unit}`;

    if (currentRoles) {
        roleBox.classList.remove('hidden');
        roleText.textContent = currentRoles;
    } else {
        roleBox.classList.add('hidden');
        roleText.textContent = '';
    }

    roleSelect.innerHTML = '';
    roles.forEach((r) => {
        const opt = document.createElement('option');
        opt.value = r.id;
        opt.textContent = r.name;
        roleSelect.appendChild(opt);
    });

    actionSelect.value = 'assign';
    toggleRoleSelect();
    document.getElementById('cm-reason').value = '';
    document.getElementById('cm-letter').value = '';

    if (modal && !modal.open) modal.showModal();
}

function closeCommitteeModal() {
    const modal = document.getElementById('committee-change-modal');
    if (modal && modal.open) modal.close();
}

function toggleRoleSelect() {
    const action = document.getElementById('cm-action')?.value;
    const group = document.getElementById('cm-role-group');
    const select = document.getElementById('cm-role-select');
    const isAssign = action === 'assign';
    if (group) group.classList.toggle('hidden', !isAssign);
    if (select) select.required = isAssign;
}
</script>
@endsection
