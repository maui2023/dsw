@extends('layouts.app')
@section('title', 'Kewangan ' . $block->name . ' — Bendahari')
@section('page_title', 'Kewangan ' . $block->name)

@section('content')
<div class="space-y-5">
    {{-- Block Switcher (if user handles multiple blocks) --}}
    @if($blocks->count() > 1)
        <form method="GET" action="{{ route('finance.index') }}" class="bg-white rounded-2xl border border-slate-200 p-3.5 flex flex-wrap items-center gap-3 shadow-xs">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label for="finance_block_id" class="text-xs font-semibold text-slate-700">Pilih Blok:</label>
            <select id="finance_block_id" name="block_id" onchange="this.form.submit()" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($blocks as $b)
                    <option value="{{ $b->id }}" @selected($b->id === $block->id)>{{ $b->name }} ({{ $b->rkat?->name }})</option>
                @endforeach
            </select>
        </form>
    @endif

    {{-- Balance Hero Card --}}
    <section class="rounded-2xl bg-gradient-to-br from-slate-900 via-teal-950 to-slate-900 text-white p-5 md:p-6 shadow-md space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-white/15 text-[11px] font-semibold mb-2">
                    <span>Ledger {{ $block->name }}</span>
                    <span>&bull;</span>
                    <span>{{ $block->rkat?->name ?? 'RKAT' }}</span>
                </div>
                <div class="text-xs text-teal-200/85 uppercase tracking-wider font-semibold">Baki Semasa Blok</div>
                <div class="text-3xl md:text-4xl font-extrabold tracking-tight mt-0.5 {{ $summary['balance'] < 0 ? 'text-rose-300' : 'text-white' }}">
                    RM {{ number_format($summary['balance'], 2) }}
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" onclick="openEntryModal('in')"
                        class="touch-target inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs sm:text-sm cursor-pointer transition">
                    <span>+ Duit Masuk</span>
                </button>
                <button type="button" onclick="openEntryModal('out')"
                        class="touch-target inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-rose-500 hover:bg-rose-400 text-white font-bold text-xs sm:text-sm cursor-pointer transition">
                    <span>&minus; Duit Keluar</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-3 border-t border-white/15 text-xs">
            <div class="rounded-xl bg-white/10 p-3">
                <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Jumlah Masuk</div>
                <div class="text-base font-bold text-emerald-300 mt-0.5">RM {{ number_format($summary['total_in'], 2) }}</div>
            </div>
            <div class="rounded-xl bg-white/10 p-3">
                <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Jumlah Keluar</div>
                <div class="text-base font-bold text-rose-300 mt-0.5">RM {{ number_format($summary['total_out'], 2) }}</div>
            </div>
            <div class="rounded-xl bg-white/10 p-3">
                <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Masuk Bulan Ini</div>
                <div class="text-base font-bold text-white mt-0.5">RM {{ number_format($summary['month_in'], 2) }}</div>
            </div>
            <div class="rounded-xl bg-white/10 p-3">
                <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Keluar Bulan Ini</div>
                <div class="text-base font-bold text-white mt-0.5">RM {{ number_format($summary['month_out'], 2) }}</div>
            </div>
        </div>
    </section>

    {{-- Tab Switcher --}}
    <div class="grid grid-cols-2 gap-2 bg-slate-200/70 p-1 rounded-2xl">
        <a href="{{ route('finance.index', ['block_id' => $block->id, 'tab' => 'ledger']) }}"
           class="touch-target flex items-center justify-center gap-2 rounded-xl py-2.5 text-xs sm:text-sm font-bold transition {{ $tab === 'ledger' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            <span>Ledger Keluar/Masuk</span>
        </a>
        <a href="{{ route('finance.index', ['block_id' => $block->id, 'tab' => 'kutipan']) }}"
           class="touch-target flex items-center justify-center gap-2 rounded-xl py-2.5 text-xs sm:text-sm font-bold transition {{ $tab === 'kutipan' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            <span>Kutipan Penghuni</span>
            @if($summary['active_collections'] > 0)
                <span class="px-1.5 py-0.5 rounded-full bg-teal-100 text-teal-800 text-[10px] font-bold">{{ $summary['active_collections'] }}</span>
            @endif
        </a>
    </div>

    @if($tab === 'ledger')
        {{-- Ledger Filters --}}
        <form method="GET" action="{{ route('finance.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-wrap gap-2.5">
            <input type="hidden" name="block_id" value="{{ $block->id }}">
            <input type="hidden" name="tab" value="ledger">
            <select name="type" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="all" @selected($typeFilter === 'all')>Semua Transaksi</option>
                <option value="in" @selected($typeFilter === 'in')>Duit Masuk</option>
                <option value="out" @selected($typeFilter === 'out')>Duit Keluar</option>
            </select>
            <input name="month" type="month" value="{{ $monthFilter }}"
                   class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            <input name="q" type="text" value="{{ $search }}" placeholder="Cari tajuk, kategori, rujukan..."
                   class="flex-1 min-w-[160px] touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">
                Tapis
            </button>
        </form>

        {{-- Ledger Entries List --}}
        <section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="divide-y divide-slate-100">
                @forelse($entries as $entry)
                    @php $isIn = $entry->isIn(); @endphp
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl shrink-0 flex items-center justify-center font-bold text-base {{ $isIn ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ $isIn ? '↓' : '↑' }}
                            </div>
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-bold text-sm text-slate-900">{{ $entry->title }}</span>
                                    @if($entry->collection_payment_id)
                                        <span class="px-1.5 py-0.5 rounded bg-teal-50 border border-teal-200 text-teal-800 text-[10px] font-bold">Auto: Kutipan</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 flex flex-wrap gap-x-2 gap-y-0.5">
                                    <span>{{ $entry->entry_date?->format('d/m/Y') }}</span>
                                    <span>&bull;</span>
                                    <span class="font-medium text-slate-700">{{ $entry->category }}</span>
                                    <span>&bull;</span>
                                    <span>{{ $entry->payment_method }}</span>
                                    @if($entry->reference_no)
                                        <span>&bull;</span>
                                        <span class="font-mono">{{ $entry->reference_no }}</span>
                                    @endif
                                </div>
                                @if($entry->description)
                                    <p class="text-xs text-slate-500">{{ $entry->description }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2 shrink-0 pl-13 sm:pl-0">
                            <div class="text-base font-extrabold {{ $isIn ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $isIn ? '+' : '−' }} RM {{ number_format((float) $entry->amount, 2) }}
                            </div>
                            <div class="flex items-center gap-2">
                                @if($entry->receipt_path)
                                    <a href="{{ route('finance.entries.receipt', $entry) }}" target="_blank" rel="noopener"
                                       class="px-2.5 py-1 rounded-lg border border-teal-200 bg-teal-50 text-teal-800 text-[11px] font-semibold hover:bg-teal-100">
                                        Resit
                                    </a>
                                @endif
                                @if(!$entry->collection_payment_id)
                                    <form method="POST" action="{{ route('finance.entries.destroy', $entry) }}" onsubmit="return confirm('Padam rekod ledger ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                            Padam
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">
                        Belum ada rekod keluar/masuk duit bagi {{ $block->name }}. Tekan <strong>+ Duit Masuk</strong> atau <strong>− Duit Keluar</strong> untuk mula merekod.
                    </div>
                @endforelse
            </div>
        </section>

        <div>{{ $entries->links() }}</div>
    @else
        {{-- Kutipan Penghuni Tab --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs sm:text-sm text-slate-600">
                Urus senarai kutipan yuran &amp; semak rumah mana yang sudah atau belum bayar ({{ $summary['occupied_units'] }} unit dihuni).
            </p>
            <button type="button" onclick="openCollectionModal()"
                    class="touch-target px-4 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs sm:text-sm font-bold cursor-pointer transition shrink-0">
                + Cipta Kutipan Baharu
            </button>
        </div>

        <section class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($collections as $col)
                @php
                    $paidCount = (int) $col->payments_count;
                    $collected = (float) ($col->payments_sum_amount_paid ?? 0);
                    $target = $summary['occupied_units'] * (float) $col->amount_per_unit;
                    $pct = $summary['occupied_units'] > 0 ? round(($paidCount / $summary['occupied_units']) * 100) : 0;
                    $unpaidCount = max(0, $summary['occupied_units'] - $paidCount);
                @endphp
                <article class="bg-white rounded-2xl border {{ $col->isActive() ? 'border-teal-200' : 'border-slate-200 opacity-85' }} p-5 shadow-xs flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-base font-bold text-slate-900 leading-snug">{{ $col->title }}</h3>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    Kadar: <strong class="text-slate-800">RM {{ number_format((float) $col->amount_per_unit, 2) }}</strong> / rumah
                                    @if($col->due_date)
                                        &bull; Akhir: {{ $col->due_date->format('d/m/Y') }}
                                    @endif
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0 {{ $col->isActive() ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                {{ $col->isActive() ? 'AKTIF' : 'DITUTUP' }}
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-600"><strong class="text-emerald-700">{{ $paidCount }}</strong> sudah bayar &bull; <strong class="text-amber-700">{{ $unpaidCount }}</strong> belum</span>
                                <span class="font-bold text-slate-900">{{ $pct }}%</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-teal-600 rounded-full transition-all" style="width: {{ min(100, $pct) }}%"></div>
                            </div>
                            <div class="text-xs text-slate-600">
                                Terkumpul: <strong class="text-teal-800">RM {{ number_format($collected, 2) }}</strong> / RM {{ number_format($target, 2) }}
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('finance.collections.show', $col) }}"
                       class="touch-target w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold transition">
                        <span>Urus Bayaran Penghuni</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </article>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Belum ada kutipan yuran blok dicipta. Tekan <strong>+ Cipta Kutipan Baharu</strong> untuk mula menjejak bayaran setiap rumah.
                </div>
            @endforelse
        </section>
    @endif
</div>

{{-- Modal: Rekod Duit Masuk / Keluar --}}
<dialog id="finance-entry-modal" class="rounded-2xl p-0 max-w-lg w-[94vw] max-h-[90dvh] overflow-y-auto backdrop:bg-slate-900/60 shadow-2xl border border-slate-200 m-auto">
    <div class="sticky top-0 z-10 bg-white border-b border-slate-200 px-5 py-3.5 flex items-center justify-between">
        <div>
            <h3 id="fe-modal-title" class="font-bold text-slate-900 text-base">Rekod Transaksi</h3>
            <p class="text-xs text-slate-500">{{ $block->name }} &bull; Rekod terus ke ledger blok</p>
        </div>
        <button type="button" onclick="closeEntryModal()" aria-label="Tutup" class="touch-target w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">✕</button>
    </div>

    <form method="POST" action="{{ route('finance.entries.store') }}" enctype="multipart/form-data" class="p-5 space-y-4">
        @csrf
        <input type="hidden" name="block_id" value="{{ $block->id }}">
        <input type="hidden" id="fe-type-input" name="type" value="in">

        <div class="grid grid-cols-2 gap-2">
            <button type="button" id="fe-btn-in" onclick="setEntryType('in')"
                    class="touch-target py-2 rounded-xl text-xs font-bold border transition cursor-pointer">
                + Duit Masuk
            </button>
            <button type="button" id="fe-btn-out" onclick="setEntryType('out')"
                    class="touch-target py-2 rounded-xl text-xs font-bold border transition cursor-pointer">
                &minus; Duit Keluar
            </button>
        </div>

        <div>
            <label for="fe-title" class="block text-xs font-semibold text-slate-700 mb-1">Perkara / Tajuk <span class="text-rose-600">*</span></label>
            <input id="fe-title" name="title" type="text" required maxlength="150" placeholder="Contoh: Belian lampu koridor / Sumbangan ikhlas"
                   class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="fe-amount" class="block text-xs font-semibold text-slate-700 mb-1">Jumlah (RM) <span class="text-rose-600">*</span></label>
                <input id="fe-amount" name="amount" type="number" step="0.01" min="0.01" required placeholder="0.00"
                       class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
            </div>
            <div>
                <label for="fe-date" class="block text-xs font-semibold text-slate-700 mb-1">Tarikh <span class="text-rose-600">*</span></label>
                <input id="fe-date" name="entry_date" type="date" required value="{{ now()->toDateString() }}"
                       class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="fe-category" class="block text-xs font-semibold text-slate-700 mb-1">Kategori</label>
                <select id="fe-category" name="category" required class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white"></select>
            </div>
            <div>
                <label for="fe-method" class="block text-xs font-semibold text-slate-700 mb-1">Kaedah</label>
                <select id="fe-method" name="payment_method" required class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="Tunai">Tunai</option>
                    <option value="Pindahan Bank">Pindahan Bank</option>
                    <option value="QR / DuitNow">QR / DuitNow</option>
                </select>
            </div>
        </div>

        <div>
            <label for="fe-ref" class="block text-xs font-semibold text-slate-700 mb-1">No. Rujukan (Pilihan)</label>
            <input id="fe-ref" name="reference_no" type="text" maxlength="64" placeholder="Contoh: INV-001 / Resit Kedai"
                   class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
        </div>

        <div>
            <label for="fe-desc" class="block text-xs font-semibold text-slate-700 mb-1">Catatan (Pilihan)</label>
            <textarea id="fe-desc" name="description" rows="2" maxlength="1000" placeholder="Keterangan tambahan..."
                      class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white"></textarea>
        </div>

        <div>
            <label for="fe-receipt" class="block text-xs font-semibold text-slate-700 mb-1">Resit / Bukti (Pilihan — PDF/JPG/PNG, maks 5MB)</label>
            <input id="fe-receipt" name="receipt" type="file" accept=".pdf,image/jpeg,image/png"
                   class="w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-800 border border-slate-200 rounded-xl p-1.5 bg-slate-50">
        </div>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" onclick="closeEntryModal()" class="touch-target px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-semibold cursor-pointer">Batal</button>
            <button type="submit" id="fe-submit-btn" class="touch-target px-5 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold cursor-pointer">Simpan Rekod</button>
        </div>
    </form>
</dialog>

{{-- Modal: Cipta Kutipan Baharu --}}
<dialog id="collection-modal" class="rounded-2xl p-0 max-w-md w-[94vw] max-h-[90dvh] overflow-y-auto backdrop:bg-slate-900/60 shadow-2xl border border-slate-200 m-auto">
    <div class="sticky top-0 z-10 bg-white border-b border-slate-200 px-5 py-3.5 flex items-center justify-between">
        <div>
            <h3 class="font-bold text-slate-900 text-base">Cipta Kutipan Baharu</h3>
            <p class="text-xs text-slate-500">{{ $block->name }} ({{ $summary['occupied_units'] }} unit dihuni)</p>
        </div>
        <button type="button" onclick="closeCollectionModal()" aria-label="Tutup" class="touch-target w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">✕</button>
    </div>

    <form method="POST" action="{{ route('finance.collections.store') }}" class="p-5 space-y-4">
        @csrf
        <input type="hidden" name="block_id" value="{{ $block->id }}">

        <div>
            <label for="col-title" class="block text-xs font-semibold text-slate-700 mb-1">Tajuk Kutipan <span class="text-rose-600">*</span></label>
            <input id="col-title" name="title" type="text" required maxlength="150" placeholder="Contoh: Yuran Blok Januari 2027"
                   class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="col-amount" class="block text-xs font-semibold text-slate-700 mb-1">Kadar / Rumah (RM) <span class="text-rose-600">*</span></label>
                <input id="col-amount" name="amount_per_unit" type="number" step="0.50" min="0.50" required placeholder="10.00"
                       class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
            </div>
            <div>
                <label for="col-due" class="block text-xs font-semibold text-slate-700 mb-1">Tarikh Akhir (Pilihan)</label>
                <input id="col-due" name="due_date" type="date"
                       class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            </div>
        </div>

        <div>
            <label for="col-notes" class="block text-xs font-semibold text-slate-700 mb-1">Catatan (Pilihan)</label>
            <textarea id="col-notes" name="notes" rows="2" maxlength="1000" placeholder="Contoh: Untuk dana kebajikan &amp; gotong-royong blok"
                      class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white"></textarea>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" onclick="closeCollectionModal()" class="touch-target px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-semibold cursor-pointer">Batal</button>
            <button type="submit" class="touch-target px-5 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold cursor-pointer">Cipta Kutipan</button>
        </div>
    </form>
</dialog>

<script>
const CATEGORIES_IN = @json($categoriesIn);
const CATEGORIES_OUT = @json($categoriesOut);

function setEntryType(type) {
    const input = document.getElementById('fe-type-input');
    const title = document.getElementById('fe-modal-title');
    const btnIn = document.getElementById('fe-btn-in');
    const btnOut = document.getElementById('fe-btn-out');
    const catSelect = document.getElementById('fe-category');
    const submitBtn = document.getElementById('fe-submit-btn');

    input.value = type;
    if (type === 'in') {
        title.textContent = 'Rekod Duit Masuk';
        btnIn.className = 'touch-target py-2 rounded-xl text-xs font-bold border transition cursor-pointer bg-emerald-600 border-emerald-600 text-white';
        btnOut.className = 'touch-target py-2 rounded-xl text-xs font-bold border transition cursor-pointer bg-white border-slate-300 text-slate-600';
        submitBtn.className = 'touch-target px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold cursor-pointer';
    } else {
        title.textContent = 'Rekod Duit Keluar';
        btnOut.className = 'touch-target py-2 rounded-xl text-xs font-bold border transition cursor-pointer bg-rose-600 border-rose-600 text-white';
        btnIn.className = 'touch-target py-2 rounded-xl text-xs font-bold border transition cursor-pointer bg-white border-slate-300 text-slate-600';
        submitBtn.className = 'touch-target px-5 py-2 rounded-xl bg-rose-700 hover:bg-rose-800 text-white text-sm font-bold cursor-pointer';
    }

    const cats = type === 'in' ? CATEGORIES_IN : CATEGORIES_OUT;
    catSelect.innerHTML = '';
    cats.forEach((c) => {
        const opt = document.createElement('option');
        opt.value = c;
        opt.textContent = c;
        catSelect.appendChild(opt);
    });
}

function openEntryModal(type) {
    setEntryType(type);
    const modal = document.getElementById('finance-entry-modal');
    if (modal && !modal.open) modal.showModal();
}

function closeEntryModal() {
    const modal = document.getElementById('finance-entry-modal');
    if (modal && modal.open) modal.close();
}

function openCollectionModal() {
    const modal = document.getElementById('collection-modal');
    if (modal && !modal.open) modal.showModal();
}

function closeCollectionModal() {
    const modal = document.getElementById('collection-modal');
    if (modal && modal.open) modal.close();
}
</script>
@endsection
