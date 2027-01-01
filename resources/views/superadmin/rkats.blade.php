@extends('layouts.app')
@section('title', 'Pengurusan RKAT — Superadmin')
@section('page_title', 'Pengurusan RKAT (Superadmin)')

@section('content')
<div class="space-y-6">
    {{-- Add New RKAT --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <h2 class="text-base font-bold text-slate-900 mb-4">+ Tambah RKAT Baharu</h2>
        <form method="POST" action="{{ route('superadmin.rkats.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama RKAT</label>
                    <input name="name" type="text" required placeholder="Contoh: RKAT Kem Perdana" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Alamat</label>
                    <input name="address" type="text" placeholder="Lokasi / Kem" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Jana Blok Awal</label>
                    <select name="block_range" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                        <option value="A-J">Blok A – J (10 Blok)</option>
                        <option value="A-E">Blok A – E (5 Blok)</option>
                        <option value="none">Tiada blok dahulu</option>
                    </select>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Akaun Admin RKAT (Opsyenal)</p>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <input name="admin_name" type="text" placeholder="Nama Admin" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <input name="admin_email" type="email" placeholder="Emel Admin" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <input name="admin_phone" type="text" placeholder="No. Tel WhatsApp" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <input name="admin_password" type="password" placeholder="Kata Laluan (min 6)" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <button type="submit" class="touch-target px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-semibold text-sm cursor-pointer">
                Cipta RKAT Baharu
            </button>
        </form>
    </section>

    {{-- List RKATs --}}
    <section class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($rkats as $rkat)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="font-bold text-lg text-slate-900">{{ $rkat->name }}</h3>
                            <p class="text-xs text-slate-500">{{ $rkat->address ?? $rkat->slug }}</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $rkat->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                            {{ $rkat->is_active ? 'Aktif' : 'Tidak Aktif' }}
                        </span>
                    </div>
                    <div class="mt-3 text-xs text-slate-600 flex gap-4">
                        <span><strong>{{ $rkat->blocks_count }}</strong> Blok</span>
                        <span><strong>{{ $rkat->users_count }}</strong> Pengguna</span>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route('blocks.index', ['rkat_id' => $rkat->id]) }}" class="text-xs font-semibold text-teal-700 hover:underline">
                        Lihat Blok &rarr;
                    </a>
                    <form method="POST" action="{{ route('superadmin.rkats.toggle', $rkat) }}">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-slate-600 hover:text-slate-900 cursor-pointer">
                            {{ $rkat->is_active ? 'Nyahaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </section>
</div>
@endsection
