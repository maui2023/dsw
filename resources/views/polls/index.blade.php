@extends('layouts.app')
@section('title', 'Undian — RKAT Desa Setia Wira')
@section('page_title', 'Undian Komuniti')

@section('content')
<div class="space-y-6">
    @if(in_array($user->role, ['admin', 'manager'], true))
        <details class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <summary class="font-bold text-slate-900 cursor-pointer touch-target flex items-center justify-between">
                <span>+ Cipta Undian Baharu</span>
                <span class="text-xs font-normal text-slate-500">Admin / Pengurus</span>
            </summary>

            <form method="POST" action="{{ route('polls.store') }}" class="mt-4 space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tajuk Undian</label>
                        <input name="title" type="text" required placeholder="Contoh: Cadangan Kutipan Kebajikan"
                               class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Skop Undian</label>
                        <select name="scope_type" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                            <option value="all_block">Semua Penghuni Blok</option>
                            <option value="committee_only">AJK Blok Sahaja</option>
                            <option value="all_rkat">Semua Blok RKAT</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Blok (Jika Berkaitan)</label>
                        <select name="block_id" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                            <option value="">-- Semua Blok / Kawasan --</option>
                            @foreach($blocks as $blk)
                                <option value="{{ $blk->id }}" @selected($blk->code === 'J')>{{ $blk->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tarikh Tutup (Opsyenal)</label>
                        <input name="closes_at" type="datetime-local" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Huraian</label>
                    <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm"></textarea>
                </div>

                <div class="space-y-2">
                    <label class="block text-sm font-medium text-slate-700">Pilihan Jawapan</label>
                    <input name="options[]" type="text" required placeholder="Pilihan 1" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    <input name="options[]" type="text" required placeholder="Pilihan 2" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    <input name="options[]" type="text" placeholder="Pilihan 3 (Opsyenal)" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>

                <div class="flex flex-wrap gap-4 text-sm">
                    <label class="inline-flex items-center gap-2"><input type="checkbox" name="allow_multiple" value="1"> Benarkan pelbagai pilihan</label>
                    <label class="inline-flex items-center gap-2"><input type="checkbox" name="is_anonymous" value="1" checked> Undi sulit</label>
                </div>

                <button type="submit" class="touch-target px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-semibold text-sm cursor-pointer">
                    Terbitkan Undian
                </button>
            </form>
        </details>
    @endif

    <div class="space-y-4">
        @forelse($polls as $poll)
            @php
                $votedIds = $userVotedOptions[$poll->id] ?? [];
                $hasVoted = count($votedIds) > 0;
                $totalVotes = max(1, $poll->options->sum('votes_count'));
            @endphp
            <article class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 mb-1">
                            {{ $poll->block ? $poll->block->name : 'Semua Blok' }}
                            &bull;
                            {{ $poll->scope_type === 'committee_only' ? 'AJK Sahaja' : 'Terbuka' }}
                        </span>
                        <h2 class="text-base md:text-lg font-bold text-slate-900">{{ $poll->title }}</h2>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $poll->isOpen() ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                        {{ $poll->isOpen() ? 'Dibuka' : 'Ditutup' }}
                    </span>
                </div>

                @if($poll->description)
                    <p class="text-sm text-slate-600 mb-4">{{ $poll->description }}</p>
                @endif

                @if($poll->isOpen() && !$hasVoted && !$user->isSuperadmin())
                    <form method="POST" action="{{ route('polls.vote', $poll) }}" class="space-y-2.5">
                        @csrf
                        @foreach($poll->options as $opt)
                            <label class="touch-target flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:border-teal-500 cursor-pointer">
                                <input type="{{ $poll->allow_multiple ? 'checkbox' : 'radio' }}"
                                       name="option_ids[]"
                                       value="{{ $opt->id }}"
                                       class="w-4 h-4 text-teal-700">
                                <span class="text-sm font-medium text-slate-800">{{ $opt->label }}</span>
                            </label>
                        @endforeach
                        <button type="submit" class="mt-2 touch-target px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-semibold text-sm cursor-pointer">
                            Hantar Undian
                        </button>
                    </form>
                @else
                    <div class="space-y-2.5">
                        @foreach($poll->options as $opt)
                            @php
                                $pct = $poll->votes_count > 0 ? round(($opt->votes_count / $totalVotes) * 100) : 0;
                                $isMine = in_array($opt->id, $votedIds);
                            @endphp
                            <div class="p-3 rounded-xl border {{ $isMine ? 'border-teal-500 bg-teal-50/40' : 'border-slate-200' }}">
                                <div class="flex justify-between text-sm mb-1.5">
                                    <span class="font-medium text-slate-800">
                                        {{ $opt->label }}
                                        @if($isMine) <span class="text-xs font-semibold text-teal-700">(Pilihan Anda)</span> @endif
                                    </span>
                                    <span class="text-xs font-semibold text-slate-600">{{ $opt->votes_count }} ({{ $pct }}%)</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full bg-teal-600 rounded-full" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if(in_array($user->role, ['admin', 'manager'], true) && $poll->isOpen())
                    <form method="POST" action="{{ route('polls.close', $poll) }}" class="mt-4 pt-3 border-t border-slate-100">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-rose-700 hover:underline cursor-pointer">Tutup Undian Ini</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Belum ada undian buat masa ini.
            </div>
        @endforelse
    </div>
</div>
@endsection
