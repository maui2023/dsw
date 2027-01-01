@extends('layouts.app')
@section('title', $block->name . ' — Pengurusan Unit & AJK')
@section('page_title', $block->name . ' (' . $block->rkat->name . ')')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('blocks.index') }}" class="text-sm font-semibold text-teal-700 hover:underline">&larr; Senarai Blok</a>

        {{-- Excel Import --}}
        <form method="POST" action="{{ route('blocks.import', $block) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2 bg-white border border-slate-200 rounded-xl p-2">
            @csrf
            <input name="excel_file" type="file" accept=".xlsx,.xls,.csv" required class="text-xs text-slate-600">
            <button type="submit" class="touch-target px-3.5 py-1.5 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                Import Excel
            </button>
        </form>
    </div>

    {{-- Search & Filter --}}
    <form method="GET" action="{{ route('blocks.show', $block) }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap gap-3">
        <input name="q" type="text" value="{{ $search }}" placeholder="Cari unit (J-10-6), nama, no. tentera, telefon..."
               class="flex-1 min-w-[200px] touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        <select name="status" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="">Semua Status</option>
            <option value="occupied" @selected($statusFilter === 'occupied')>Dihuni</option>
            <option value="vacant" @selected($statusFilter === 'vacant')>RUMAH KOSONG</option>
        </select>
        <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold cursor-pointer">Cari</button>
    </form>

    {{-- Units List --}}
    <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($units as $unit)
            @php $resident = $unit->currentOccupancy?->user; @endphp
            <div class="bg-white rounded-2xl border {{ $unit->status === 'vacant' ? 'border-amber-200 bg-amber-50/30' : 'border-slate-200' }} p-4 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-bold text-base text-slate-900">{{ $unit->unit_code }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $unit->status === 'vacant' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                            {{ $unit->status === 'vacant' ? 'RUMAH KOSONG' : 'Dihuni' }}
                        </span>
                    </div>

                    @if($resident)
                        <div class="text-sm font-semibold text-slate-800">{{ $resident->name }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            {{ $resident->rank_grade ?? '-' }} &bull; {{ $resident->military_ic_no ?? '-' }}
                        </div>
                        <div class="text-xs text-teal-700 font-mono mt-1">{{ $resident->phone_e164 ?? 'Tiada telefon' }}</div>
                    @else
                        <p class="text-xs text-slate-500 italic">Unit ini tiada penghuni semasa.</p>
                    @endif
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100">
                    @if($resident)
                        <form method="POST" action="{{ route('units.check-out', $unit) }}" onsubmit="return confirm('Kosongkan unit {{ $unit->unit_code }}?')">
                            @csrf
                            <button type="submit" class="w-full touch-target px-3 py-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-semibold cursor-pointer">
                                Keluar / Kosongkan Unit
                            </button>
                        </form>
                    @else
                        <details>
                            <summary class="text-xs font-semibold text-teal-700 cursor-pointer">+ Daftar Penghuni Masuk</summary>
                            <form method="POST" action="{{ route('units.check-in', $unit) }}" class="mt-2.5 space-y-2">
                                @csrf
                                <input name="name" type="text" required placeholder="Nama Penuh" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                <div class="grid grid-cols-2 gap-2">
                                    <input name="rank_grade" type="text" placeholder="Pangkat (KPL/SJN)" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                    <input name="military_ic_no" type="text" placeholder="No. Tentera/MyKad" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                </div>
                                <input name="phone" type="text" required placeholder="No. Tel (0123456789)" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                <button type="submit" class="w-full py-1.5 rounded-lg bg-teal-700 text-white text-xs font-semibold cursor-pointer">Simpan</button>
                            </form>
                        </details>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Tiada unit ditemui dalam {{ $block->name }}. Sila muat naik fail Excel di atas untuk mengimport penghuni.
            </div>
        @endforelse
    </section>

    <div>{{ $units->links() }}</div>

    {{-- Block Managers Management (Admin of same RKAT & Superadmin only) --}}
    @if($user->canManageRkat($block->rkat_id))
        <section class="bg-white rounded-2xl border border-teal-200 p-5 shadow-xs space-y-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Pengurus {{ $block->name }} (Akses Blok)</h3>
                <p class="text-xs text-slate-500">Pengurus blok boleh menjadi penghuni sedia ada atau akaun staf baharu. Mereka hanya boleh mengurus {{ $block->name }} sahaja.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                {{-- Assign existing resident/user --}}
                <form method="POST" action="{{ route('blocks.managers.assign', $block) }}" class="space-y-2 bg-slate-50 p-4 rounded-xl border border-slate-200">
                    @csrf
                    <label class="block text-xs font-semibold text-slate-700">Lantik daripada Penghuni / Pengguna {{ $block->rkat->name }}</label>
                    <div class="flex gap-2">
                        <select name="user_id" required class="flex-1 touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            @foreach($managerCandidates as $cand)
                                <option value="{{ $cand->id }}">{{ $cand->name }} ({{ $cand->role === 'manager' ? 'Pengurus' : 'Penghuni' }})</option>
                            @endforeach
                        </select>
                        <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">Lantik</button>
                    </div>
                </form>

                {{-- Create new manager account --}}
                <details class="bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <summary class="text-xs font-semibold text-teal-800 cursor-pointer">+ Cipta Akaun Pengurus Baharu</summary>
                    <form method="POST" action="{{ route('blocks.managers.create', $block) }}" class="mt-3 space-y-2">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <input name="name" type="text" required placeholder="Nama Penuh" class="rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                            <input name="email" type="email" required placeholder="Emel" class="rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                            <input name="phone" type="text" placeholder="No. WhatsApp" class="rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                            <input name="password" type="password" required placeholder="Kata Laluan (min 6)" class="rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                        </div>
                        <button type="submit" class="touch-target px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer">Cipta &amp; Tugaskan</button>
                    </form>
                </details>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($block->managers as $mgr)
                    <div class="py-2.5 flex items-center justify-between gap-2 text-sm">
                        <div>
                            <span class="font-semibold text-slate-900">{{ $mgr->name }}</span>
                            <span class="text-xs text-slate-500">({{ $mgr->email ?? $mgr->phone_e164 ?? 'Penghuni' }})</span>
                        </div>
                        <form method="POST" action="{{ route('blocks.managers.remove', [$block, $mgr]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-700 hover:underline cursor-pointer">Keluarkan</button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada pengurus dilantik untuk {{ $block->name }}.</p>
                @endforelse
            </div>
        </section>
    @endif

    {{-- Dynamic Committee Management --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <h3 class="text-base font-bold text-slate-900">Jawatan Kuasa (AJK) {{ $block->name }}</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <form method="POST" action="{{ route('blocks.committee-roles.store', $block) }}" class="flex gap-2">
                @csrf
                <input name="name" type="text" required placeholder="Tambah jawatan baharu (cth: Biro Sukan)" class="flex-1 touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">+ Jawatan</button>
            </form>

            <form method="POST" action="{{ route('blocks.committees.assign', $block) }}" class="flex flex-wrap gap-2">
                @csrf
                <select name="committee_role_id" required class="flex-1 touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach($committeeRoles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
                <select name="user_id" required class="flex-1 touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach($occupiedResidents as $res)
                        <option value="{{ $res->id }}">{{ $res->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-teal-700 text-white text-xs font-semibold cursor-pointer">Lantik</button>
            </form>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($committees as $c)
                <div class="py-2.5 flex items-center justify-between gap-2 text-sm">
                    <div>
                        <span class="font-semibold text-teal-800">{{ $c->role->name }}:</span>
                        <span class="text-slate-900">{{ $c->user->name }}</span>
                        @if($c->user->currentOccupancy?->unit)
                            <span class="text-xs text-slate-500">({{ $c->user->currentOccupancy->unit->unit_code }})</span>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('blocks.committees.remove', $c) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-semibold text-rose-700 hover:underline cursor-pointer">Tamatkan</button>
                    </form>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada lantikan AJK untuk blok ini.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
