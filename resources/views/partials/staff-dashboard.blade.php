<div class="space-y-6">
    {{-- Admin / Manager Hero --}}
    <div class="rounded-2xl bg-gradient-to-r from-slate-900 to-teal-800 text-white p-5 md:p-6 shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-white/15 text-xs font-medium mb-2">
                <span>{{ $user->role === 'admin' ? 'Mod Admin RKAT' : 'Mod Pengurus Blok' }}</span>
                <span>&bull;</span>
                <span>{{ $rkat->name ?? 'Desa Setia Wira' }}</span>
            </div>
            <h2 class="text-xl md:text-2xl font-bold">{{ $user->role === 'admin' ? 'Papan Pemuka Admin' : 'Papan Pemuka Pengurus' }}</h2>
            <p class="text-sm text-teal-100/85 mt-0.5">
                @if($user->role === 'admin')
                    Anda mengurus semua blok &amp; pengurus dalam {{ $rkat->name }} sahaja.
                @else
                    Anda mengurus {{ $staffStats['blocks_count'] }} blok yang diamanahkan sahaja.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('blocks.index') }}" class="touch-target inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-white text-teal-900 font-semibold text-sm hover:bg-teal-50 transition">
                Urus Blok
            </a>
            <a href="{{ route('polls.index') }}" class="touch-target inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-white/15 text-white font-semibold text-sm hover:bg-white/25 transition">
                Urus Undian
            </a>
        </div>
    </div>

    {{-- Staff KPIs --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Blok Diurus</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $staffStats['blocks_count'] }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $rkat->name }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Kadar Penghunian</div>
            <div class="text-2xl font-bold text-teal-700 mt-1">{{ $staffStats['occupancy_rate'] }}%</div>
            <div class="text-xs text-slate-600 mt-1">{{ $staffStats['occupied_units'] }} / {{ $staffStats['total_units'] }} dihuni</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Kerosakan Aktif</div>
            <div class="text-2xl font-bold text-amber-700 mt-1">{{ $staffStats['open_tickets'] }}</div>
            <div class="text-xs text-slate-600 mt-1">{{ $staffStats['completed_tickets'] }} telah selesai</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Undian Dibuka</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $staffStats['open_polls'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Skop blok/RKAT anda</div>
        </div>
    </div>

    {{-- Blocks Grid with Managers --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="flex items-center justify-between gap-3 mb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">
                    {{ $user->role === 'admin' ? 'Senarai Blok & Pengurus (' . $rkat->name . ')' : 'Blok Yang Diamanahkan' }}
                </h3>
                <p class="text-xs text-slate-500">
                    {{ $user->role === 'admin' ? 'Klik mana-mana blok untuk mengurus unit, AJK atau melantik pengurus blok.' : 'Akses dihadkan kepada blok yang diamanahkan sahaja.' }}
                </p>
            </div>
            <a href="{{ route('blocks.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Semua Blok &rarr;</a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            @foreach($blocks as $blk)
                <a href="{{ route('blocks.show', $blk) }}"
                   class="rounded-xl border p-3.5 transition {{ $blk->units_count > 0 ? 'border-teal-200 bg-teal-50/40 hover:border-teal-400' : 'border-slate-200 bg-slate-50/60 hover:border-slate-400' }}">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-900">{{ $blk->name }}</span>
                        @if($blk->units_count > 0)
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        @endif
                    </div>
                    @if($blk->units_count > 0)
                        <div class="mt-2 text-xs text-slate-600">
                            <div><strong class="text-slate-900">{{ $blk->occupied_units_count }}</strong> dihuni</div>
                            <div>{{ $blk->vacant_units_count }} kosong / {{ $blk->units_count }} unit</div>
                        </div>
                    @else
                        <div class="mt-2 text-xs text-slate-400">Data kosong</div>
                    @endif
                    <div class="mt-2 pt-2 border-t border-slate-200/70 text-[11px] text-slate-500 truncate">
                        Pengurus: {{ $blk->managers->count() > 0 ? $blk->managers->pluck('name')->join(', ') : 'Belum dilantik' }}
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Active Polls / AJK Election --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900">Undian Aktif</h3>
                <a href="{{ route('polls.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Lihat Undian &rarr;</a>
            </div>
            @if(!empty($ajkElection))
                <a href="{{ route('polls.index') }}" class="block p-3.5 rounded-xl border border-teal-300 bg-teal-50/40 hover:border-teal-500 transition">
                    <div class="flex items-start justify-between gap-2">
                        <div class="font-bold text-sm text-slate-900 leading-snug">{{ $ajkElection->title }}</div>
                        <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-medium {{ $ajkElection->isOpen() ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                            {{ $ajkElection->isOpen() ? 'Dibuka' : 'Ditutup' }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-600 mt-1.5">
                        {{ $ajkElection->block?->name ?? 'Blok J' }} &bull; {{ $ajkElectionVoters ?? 0 }} pengundi &bull; {{ $ajkElection->positions_count }} jawatan &bull; {{ $ajkElection->candidates_count }} calon
                    </div>
                </a>
            @else
                <p class="text-sm text-slate-500">Tiada undian aktif.</p>
            @endif
        </section>

        {{-- Recent Tickets --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900">Laporan Kerosakan Terkini</h3>
                <a href="{{ route('tickets.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Lihat Semua &rarr;</a>
            </div>
            @forelse($recentTickets as $ticket)
                <a href="{{ route('tickets.show', $ticket) }}" class="block p-3.5 rounded-xl border border-slate-200 hover:border-teal-400 transition mb-2.5 last:mb-0">
                    <div class="flex items-start justify-between gap-2">
                        <div class="font-semibold text-sm text-slate-900">{{ $ticket->title }}</div>
                        <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-700">
                            {{ $ticket->statusLabel() }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-500 mt-1">
                        {{ $ticket->unit?->unit_code ?? $ticket->block?->name }} &bull; {{ $ticket->created_at->diffForHumans() }}
                    </div>
                </a>
            @empty
                <p class="text-sm text-slate-500">Tiada laporan kerosakan.</p>
            @endforelse
        </section>
    </div>
</div>
