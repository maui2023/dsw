@extends('layouts.app')
@section('title', 'Pengurusan Blok A–J — ' . $rkat->name)
@section('page_title', 'Pengurusan Blok A–J')

@section('content')
<div class="space-y-6">
    @if($user->isSuperadmin() && $allRkats->count() > 1)
        <form method="GET" action="{{ route('blocks.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center gap-3">
            <label for="rkat_id" class="text-sm font-semibold text-slate-700">Pilih RKAT:</label>
            <select id="rkat_id" name="rkat_id" onchange="this.form.submit()" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($allRkats as $item)
                    <option value="{{ $item->id }}" @selected($item->id === $rkat->id)>{{ $item->name }}</option>
                @endforeach
            </select>
        </form>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($blocks as $block)
            <a href="{{ route('blocks.show', $block) }}" class="bg-white rounded-2xl border border-slate-200 p-5 hover:border-teal-500 transition shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-lg font-bold text-slate-900">{{ $block->name }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $block->units_count > 0 ? 'bg-teal-100 text-teal-800' : 'bg-slate-100 text-slate-500' }}">
                            {{ $block->units_count > 0 ? 'Aktif' : 'Data Kosong' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">{{ $rkat->name }}</p>
                    <p class="text-[11px] text-teal-700 mt-1 truncate">
                        Pengurus: {{ $block->managers->count() > 0 ? $block->managers->pluck('name')->join(', ') : 'Belum dilantik' }}
                    </p>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 grid grid-cols-3 gap-2 text-center">
                    <div>
                        <div class="text-base font-bold text-slate-900">{{ $block->units_count }}</div>
                        <div class="text-[11px] text-slate-500">Unit</div>
                    </div>
                    <div>
                        <div class="text-base font-bold text-emerald-700">{{ $block->occupied_units_count }}</div>
                        <div class="text-[11px] text-slate-500">Dihuni</div>
                    </div>
                    <div>
                        <div class="text-base font-bold text-amber-700">{{ $block->vacant_units_count }}</div>
                        <div class="text-[11px] text-slate-500">Kosong</div>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
</div>
@endsection
