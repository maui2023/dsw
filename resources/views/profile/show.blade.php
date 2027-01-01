@extends('layouts.app')
@section('title', 'Profil & Keluarga — RKAT Desa Setia Wira')
@section('page_title', 'Profil & Ahli Keluarga')

@section('content')
<div class="space-y-6">
    {{-- Profile Card --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="flex items-center gap-4 mb-5">
            @if($user->avatar_path)
                <img src="{{ asset('storage/' . $user->avatar_path) }}" alt="Foto profil" class="w-16 h-16 rounded-full object-cover border border-slate-200">
            @else
                <div class="w-16 h-16 rounded-full bg-teal-100 text-teal-800 font-bold text-xl flex items-center justify-center">
                    {{ mb_substr($user->name, 0, 1) }}
                </div>
            @endif
            <div>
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
            </div>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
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

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tukar Gambar Profil (Maks 2MB)</label>
                <input name="avatar" type="file" accept="image/*" class="text-sm text-slate-600">
            </div>

            <button type="submit" class="touch-target px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-semibold text-sm cursor-pointer">
                Simpan Profil
            </button>
        </form>
    </section>

    {{-- Family Members (Hidden for Superadmin) --}}
    @if(!$user->isSuperadmin())
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <h3 class="text-base font-bold text-slate-900">Senarai Ahli Keluarga / Tanggungan</h3>

        <form method="POST" action="{{ route('profile.family.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
            @csrf
            <input name="name" type="text" required placeholder="Nama Ahli Keluarga" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            <select name="relationship" required class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="Pasangan">Pasangan</option>
                <option value="Anak">Anak</option>
                <option value="Ibu / Bapa">Ibu / Bapa</option>
                <option value="Tanggungan Lain">Tanggungan Lain</option>
            </select>
            <input name="age" type="number" min="0" max="120" placeholder="Umur" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            <button type="submit" class="touch-target rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm px-4 py-2 cursor-pointer">
                + Tambah
            </button>
        </form>

        <div class="divide-y divide-slate-100">
            @forelse($familyMembers as $member)
                <div class="py-3 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-semibold text-sm text-slate-900">{{ $member->name }}</div>
                        <div class="text-xs text-slate-500">
                            {{ $member->relationship }}
                            @if($member->age !== null) &bull; {{ $member->age }} tahun @endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('profile.family.destroy', $member) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="touch-target px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 rounded-lg cursor-pointer">
                            Padam
                        </button>
                    </form>
                </div>
            @empty
                <p class="text-sm text-slate-500 py-2">Tiada ahli keluarga didaftarkan lagi.</p>
            @endforelse
        </div>
    </section>
    @endif
</div>
@endsection
