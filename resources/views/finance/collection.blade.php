@extends('layouts.app')
@section('title', $collection->title . ' — Kutipan ' . $collection->block->name)
@section('page_title', 'Bayaran Penghuni')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('finance.index', ['block_id' => $collection->block_id, 'tab' => 'kutipan']) }}"
           class="text-sm font-semibold text-teal-700 hover:underline">
            &larr; Kembali ke Senarai Kutipan
        </a>

        <form method="POST" action="{{ route('finance.collections.toggle', $collection) }}">
            @csrf
            <button type="submit"
                    class="touch-target px-3.5 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition {{ $collection->isActive() ? 'border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : 'border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                {{ $collection->isActive() ? 'Tutup Kutipan' : 'Buka Semula Kutipan' }}
            </button>
        </form>
    </div>

    {{-- Progress Hero Card --}}
    <section class="rounded-2xl bg-gradient-to-br from-slate-900 via-teal-950 to-slate-900 text-white p-5 md:p-6 shadow-md space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold mb-1.5">
                    <span class="px-2.5 py-0.5 rounded-full bg-white/15">{{ $collection->block->name }}</span>
                    <span class="px-2.5 py-0.5 rounded-full {{ $collection->isActive() ? 'bg-emerald-500/25 text-emerald-100' : 'bg-rose-500/25 text-rose-100' }}">
                        {{ $collection->isActive() ? 'AKTIF' : 'DITUTUP' }}
                    </span>
                    @if($collection->due_date)
                        <span class="px-2.5 py-0.5 rounded-full bg-white/10 text-teal-100">Tarikh Akhir: {{ $collection->due_date->format('d/m/Y') }}</span>
                    @endif
                </div>
                <h2 class="text-lg md:text-2xl font-bold">{{ $collection->title }}</h2>
                @if($collection->notes)
                    <p class="text-xs text-teal-100/80 mt-0.5">{{ $collection->notes }}</p>
                @endif
            </div>
            <div class="text-left sm:text-right shrink-0">
                <div class="text-[10px] uppercase tracking-wider text-teal-200 font-semibold">Kadar / Rumah</div>
                <div class="text-2xl font-extrabold">RM {{ number_format((float) $collection->amount_per_unit, 2) }}</div>
            </div>
        </div>

        <div class="space-y-2 pt-3 border-t border-white/15">
            <div class="flex items-center justify-between text-xs">
                <span>Progress Kutipan</span>
                <span class="font-bold">{{ $stats['paid_count'] }} / {{ $stats['total_units'] }} rumah ({{ $stats['pct'] }}%)</span>
            </div>
            <div class="w-full h-2.5 rounded-full bg-white/15 overflow-hidden">
                <div class="h-full bg-emerald-400 rounded-full transition-all" style="width: {{ min(100, $stats['pct']) }}%"></div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-2 text-xs">
                <div class="rounded-xl bg-white/10 p-2.5">
                    <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Sudah Bayar</div>
                    <div class="text-base font-bold text-emerald-300">{{ $stats['paid_count'] }} rumah</div>
                </div>
                <div class="rounded-xl bg-white/10 p-2.5">
                    <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Belum Bayar</div>
                    <div class="text-base font-bold text-amber-300">{{ $stats['unpaid_count'] }} rumah</div>
                </div>
                <div class="rounded-xl bg-white/10 p-2.5">
                    <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Terkumpul</div>
                    <div class="text-base font-bold text-white">RM {{ number_format($stats['collected_total'], 2) }}</div>
                </div>
                <div class="rounded-xl bg-white/10 p-2.5">
                    <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Baki Belum Kutip</div>
                    <div class="text-base font-bold text-amber-200">RM {{ number_format($stats['remaining_total'], 2) }}</div>
                </div>
            </div>
        </div>
    </section>

    {{-- Filter & Search --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('finance.collections.show', array_filter(['collection' => $collection->id, 'q' => $search])) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition {{ $filter === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:border-teal-400' }}">
                Semua ({{ $stats['total_units'] }})
            </a>
            <a href="{{ route('finance.collections.show', array_filter(['collection' => $collection->id, 'filter' => 'unpaid', 'q' => $search])) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition {{ $filter === 'unpaid' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-slate-700 border-slate-200 hover:border-amber-400' }}">
                Belum Bayar ({{ $stats['unpaid_count'] }})
            </a>
            <a href="{{ route('finance.collections.show', array_filter(['collection' => $collection->id, 'filter' => 'paid', 'q' => $search])) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition {{ $filter === 'paid' ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-white text-slate-700 border-slate-200 hover:border-emerald-400' }}">
                Sudah Bayar ({{ $stats['paid_count'] }})
            </a>
        </div>

        <form method="GET" action="{{ route('finance.collections.show', $collection) }}" class="flex gap-2">
            @if($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <input name="q" type="text" value="{{ $search }}" placeholder="Cari unit (J-10-6), nama, no. telefon..."
                   class="flex-1 min-w-0 touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">
                Cari
            </button>
        </form>
    </div>

    {{-- Houses Payment List --}}
    <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
        @forelse($filteredUnits as $unit)
            @php
                $resident = $unit->currentOccupancy?->user;
                $payment = $paymentsByUnit->get($unit->id);
            @endphp
            <article class="rounded-2xl border p-4 shadow-xs flex flex-col justify-between gap-3 {{ $payment ? 'bg-emerald-50/40 border-emerald-200' : 'bg-white border-slate-200' }}">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-extrabold text-base text-slate-900">{{ $unit->unit_code }}</span>
                        @if($payment)
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold">
                                ✓ SUDAH BAYAR
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold">
                                BELUM BAYAR
                            </span>
                        @endif
                    </div>

                    <div class="text-sm font-semibold text-slate-900 leading-snug">{{ $resident?->name ?? 'Penghuni' }}</div>
                    <div class="text-[11px] text-teal-700 font-mono">{{ $resident?->phone_e164 ?: '-' }}</div>

                    @if($payment)
                        <div class="pt-2 border-t border-emerald-200/70 text-[11px] text-emerald-900 space-y-0.5">
                            <div><strong>RM {{ number_format((float) $payment->amount_paid, 2) }}</strong> &bull; {{ $payment->payment_method }} &bull; {{ $payment->paid_at?->format('d/m/Y') }}</div>
                            @if($payment->notes)
                                <div class="text-slate-600">{{ $payment->notes }}</div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="pt-2 border-t {{ $payment ? 'border-emerald-200/70' : 'border-slate-100' }} flex items-center gap-2">
                    @if($payment)
                        @if($payment->ledgerEntry?->receipt_path)
                            <a href="{{ route('finance.entries.receipt', $payment->ledgerEntry) }}" target="_blank" rel="noopener"
                               class="touch-target px-3 py-1.5 rounded-xl border border-teal-200 bg-white text-teal-800 text-xs font-semibold hover:bg-teal-50">
                                Resit
                            </a>
                        @endif
                        <form method="POST" action="{{ route('finance.payments.destroy', $payment) }}" class="flex-1"
                              onsubmit="return confirm('Batalkan bayaran unit {{ $unit->unit_code }}? Rekod duit masuk di ledger akan turut dipadam.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full touch-target px-3 py-1.5 rounded-xl border border-rose-200 bg-white text-rose-700 hover:bg-rose-50 text-xs font-semibold cursor-pointer">
                                Batal / Belum Bayar
                            </button>
                        </form>
                    @else
                        <button type="button"
                                data-unit-id="{{ $unit->id }}"
                                data-unit-code="{{ $unit->unit_code }}"
                                data-resident-name="{{ $resident?->name ?? 'Penghuni' }}"
                                onclick="openPayModal(this)"
                                class="w-full touch-target px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-bold cursor-pointer transition">
                            Tandakan Sudah Bayar
                        </button>
                    @endif
                </div>
            </article>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Tiada unit ditemui bagi tapisan ini.
            </div>
        @endforelse
    </section>
</div>

{{-- Modal: Rekod Bayaran Penghuni --}}
<dialog id="pay-modal" class="rounded-2xl p-0 max-w-md w-[94vw] max-h-[90dvh] overflow-y-auto backdrop:bg-slate-900/60 shadow-2xl border border-slate-200 m-auto">
    <div class="sticky top-0 z-10 bg-white border-b border-slate-200 px-5 py-3.5 flex items-center justify-between">
        <div>
            <h3 class="font-bold text-slate-900 text-base">Rekod Bayaran Unit</h3>
            <p id="pm-subtitle" class="text-xs text-slate-500"></p>
        </div>
        <button type="button" onclick="closePayModal()" aria-label="Tutup" class="touch-target w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">✕</button>
    </div>

    <form id="pm-form" method="POST" action="" enctype="multipart/form-data" class="p-5 space-y-4">
        @csrf

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="pm-amount" class="block text-xs font-semibold text-slate-700 mb-1">Jumlah (RM) <span class="text-rose-600">*</span></label>
                <input id="pm-amount" name="amount_paid" type="number" step="0.01" min="0.01" required
                       value="{{ number_format((float) $collection->amount_per_unit, 2, '.', '') }}"
                       class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white font-bold">
            </div>
            <div>
                <label for="pm-date" class="block text-xs font-semibold text-slate-700 mb-1">Tarikh Bayar <span class="text-rose-600">*</span></label>
                <input id="pm-date" name="paid_at" type="date" required value="{{ now()->toDateString() }}"
                       class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            </div>
        </div>

        <div>
            <label for="pm-method" class="block text-xs font-semibold text-slate-700 mb-1">Kaedah Bayaran</label>
            <select id="pm-method" name="payment_method" required class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="Tunai">Tunai</option>
                <option value="Pindahan Bank">Pindahan Bank</option>
                <option value="QR / DuitNow">QR / DuitNow</option>
            </select>
        </div>

        <div>
            <label for="pm-notes" class="block text-xs font-semibold text-slate-700 mb-1">Catatan (Pilihan)</label>
            <input id="pm-notes" name="notes" type="text" maxlength="255" placeholder="Contoh: Bayar kepada Bendahari di lobi"
                   class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
        </div>

        <div>
            <label for="pm-receipt" class="block text-xs font-semibold text-slate-700 mb-1">Resit (Pilihan — PDF/JPG/PNG, maks 5MB)</label>
            <input id="pm-receipt" name="receipt" type="file" accept=".pdf,image/jpeg,image/png"
                   class="w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-800 border border-slate-200 rounded-xl p-1.5 bg-slate-50">
        </div>

        <p class="text-[11px] text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2">
            Bayaran ini akan direkodkan secara automatik sebagai <strong>Duit Masuk</strong> di dalam Ledger Blok.
        </p>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" onclick="closePayModal()" class="touch-target px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-semibold cursor-pointer">Batal</button>
            <button type="submit" class="touch-target px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold cursor-pointer">Sahkan Bayar</button>
        </div>
    </form>
</dialog>

@php
    $payUrlBase = url('/kewangan/kutipan/' . $collection->id . '/pay');
    $defaultAmountStr = number_format((float) $collection->amount_per_unit, 2, '.', '');
@endphp
<script>
const PAY_URL_BASE = @json($payUrlBase);
const DEFAULT_AMOUNT = @json($defaultAmountStr);

function openPayModal(btn) {
    const modal = document.getElementById('pay-modal');
    const form = document.getElementById('pm-form');
    const subtitle = document.getElementById('pm-subtitle');

    form.action = `${PAY_URL_BASE}/${btn.dataset.unitId}`;
    subtitle.textContent = `Unit ${btn.dataset.unitCode} • ${btn.dataset.residentName}`;
    document.getElementById('pm-amount').value = DEFAULT_AMOUNT;
    document.getElementById('pm-notes').value = '';
    document.getElementById('pm-receipt').value = '';

    if (modal && !modal.open) modal.showModal();
}

function closePayModal() {
    const modal = document.getElementById('pay-modal');
    if (modal && modal.open) modal.close();
}
</script>
@endsection
